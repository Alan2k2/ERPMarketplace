<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Adapters;

use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\PlatformCore\Domain\Contracts\EventConsumer;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;

/**
 * SRA.pdf Page 21: Purchase -> Inventory -> Finance
 * Consumes inventory.goods.received.v1 and posts Debit Inventory Asset (1200) / Credit Accounts Payable (2000).
 */
final class GoodsReceivedConsumer implements EventConsumer
{
    public function __construct(
        private readonly PostJournal $postJournal,
    ) {}

    public function consumerName(): string
    {
        return 'accounting.goods_received_consumer';
    }

    public function handles(): array
    {
        return ['inventory.goods.received.v1'];
    }

    public function handle(DomainEvent $event): void
    {
        $isEntitled = Entitlement::query()
            ->where('tenant_id', $event->tenantId)
            ->where('app_slug', 'accounting')
            ->where('status', 'active')
            ->exists();

        $isActive = TenantApplication::query()
            ->where('tenant_id', $event->tenantId)
            ->where('app_slug', 'accounting')
            ->where('status', 'active')
            ->exists();

        if (! $isEntitled || ! $isActive || $event->companyId === null) {
            return;
        }

        $totalCost = (string) ($event->payload['total_cost'] ?? '0');
        if (! is_numeric($totalCost) || bccomp($totalCost, '0', 4) <= 0) {
            return;
        }

        $inventoryAsset = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '1200')
            ->first();

        $payable = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '2000')
            ->first();

        if ($inventoryAsset === null || $payable === null) {
            return;
        }

        $poNumber = (string) ($event->payload['po_number'] ?? 'PO');
        $supplier = (string) ($event->payload['supplier_name'] ?? 'Supplier');
        $currency = (string) ($event->payload['currency'] ?? 'USD');

        $this->postJournal->execute(new PostJournalCommand(
            tenantId: $event->tenantId,
            companyId: $event->companyId,
            entryDate: $event->occurredAt->format('Y-m-d'),
            description: "Auto-posted goods receipt {$poNumber} ({$supplier})",
            currency: $currency,
            lines: [
                new JournalLineInput(
                    accountId: (int) $inventoryAsset->id,
                    debit: number_format((float) $totalCost, 4, '.', ''),
                    credit: '0.0000',
                    description: "Inventory asset received ({$poNumber})",
                ),
                new JournalLineInput(
                    accountId: (int) $payable->id,
                    debit: '0.0000',
                    credit: number_format((float) $totalCost, 4, '.', ''),
                    description: "Supplier payable ({$supplier})",
                ),
            ],
            reference: $poNumber,
            externalIdempotencyKey: "event:{$event->eventId}",
            postedByUserId: isset($event->payload['actor_user_id']) ? (int) $event->payload['actor_user_id'] : null,
            correlationId: $event->correlationId,
        ));
    }
}
