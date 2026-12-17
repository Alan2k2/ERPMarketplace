<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Application\UseCases;

use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Nubicus\Inventory\Infrastructure\Persistence\Models\PurchaseOrderModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

/**
 * SRA.pdf Page 21: Purchase -> Inventory -> Finance
 * Receive goods -> record stock movement and emit inventory.goods.received.v1 in one transaction.
 */
final class ReceivePurchaseOrder
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly RecordStockMove $stockMove,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(TenantContext $context, int $poId): PurchaseOrderModel
    {
        return $this->tx->run(function () use ($context, $poId): PurchaseOrderModel {
            $po = PurchaseOrderModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('id', $poId)
                ->lockForUpdate()
                ->first();

            if ($po === null) {
                throw new DomainException('Purchase order not found in active scope.');
            }

            if ($po->status === 'received') {
                return $po;
            }

            $this->stockMove->execute(
                context: $context,
                itemId: (int) $po->item_id,
                binId: (int) $po->bin_id,
                moveType: 'receive',
                quantity: (string) $po->quantity,
                unitCost: (string) $po->unit_cost,
                reference: $po->po_number,
                notes: "GRN for supplier {$po->supplier_name}",
            );

            $po->update([
                'status' => 'received',
                'received_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                type: 'inventory.goods.received.v1',
                schemaVersion: 'v1',
                payload: [
                    'po_id' => $po->id,
                    'po_number' => $po->po_number,
                    'supplier_name' => $po->supplier_name,
                    'total_cost' => (string) $po->total_cost,
                    'currency' => $po->currency,
                    'actor_user_id' => $context->userId,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $context->correlationId,
            ));

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'inventory.po.receive',
                outcome: 'allowed',
                capability: 'inventory.procurement.manage',
                resourceType: 'inv_purchase_order',
                resourceId: (string) $po->id,
                correlationId: $context->correlationId,
                metadata: ['po_number' => $po->po_number, 'total_cost' => (string) $po->total_cost],
            );

            return $po->refresh();
        });
    }
}
