<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Application\UseCases;

use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Nubicus\Inventory\Infrastructure\Persistence\Models\BinModel;
use Nubicus\Inventory\Infrastructure\Persistence\Models\ItemModel;
use Nubicus\Inventory\Infrastructure\Persistence\Models\StockMoveModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

/**
 * SRA.pdf Page 32: Inventory movement ledger is the stock authority.
 * Enforces non-negative stock availability on issue/negative adjustments.
 */
final class RecordStockMove
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(
        TenantContext $context,
        int $itemId,
        int $binId,
        string $moveType,
        string $quantity,
        ?string $unitCost = null,
        ?string $reference = null,
        ?string $notes = null,
    ): StockMoveModel {
        return $this->tx->run(function () use (
            $context,
            $itemId,
            $binId,
            $moveType,
            $quantity,
            $unitCost,
            $reference,
            $notes,
        ): StockMoveModel {
            if (! in_array($moveType, ['receive', 'issue', 'adjust'], true)) {
                throw new DomainException("Unsupported stock move type: {$moveType}");
            }

            $item = ItemModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('id', $itemId)
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                throw new DomainException('Inventory item not found in active scope.');
            }

            $binExists = BinModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('id', $binId)
                ->exists();

            if (! $binExists) {
                throw new DomainException('Warehouse bin not found in active scope.');
            }

            $qty = number_format((float) $quantity, 4, '.', '');
            if ($moveType === 'receive') {
                if (bccomp($qty, '0', 4) <= 0) {
                    throw new DomainException('Receive quantity must be positive.');
                }
                $delta = $qty;
            } elseif ($moveType === 'issue') {
                if (bccomp($qty, '0', 4) <= 0) {
                    throw new DomainException('Issue quantity must be positive.');
                }
                $delta = bcmul($qty, '-1', 4);
            } else {
                if (bccomp($qty, '0', 4) === 0) {
                    throw new DomainException('Adjustment quantity cannot be zero.');
                }
                $delta = $qty;
            }

            if (bccomp($delta, '0', 4) < 0) {
                $currentQty = (string) (DB::table('inv_stock_moves')
                    ->where('tenant_id', $context->tenantId)
                    ->where('company_id', $context->companyId)
                    ->where('item_id', $itemId)
                    ->where('bin_id', $binId)
                    ->sum('quantity_delta') ?? '0');

                $projected = bcadd(number_format((float) $currentQty, 4, '.', ''), $delta, 4);
                if (bccomp($projected, '0', 4) < 0) {
                    throw new DomainException("Insufficient stock in bin: available {$currentQty}, attempted change {$delta}.");
                }
            }

            $move = StockMoveModel::query()->create([
                'tenant_id' => $context->tenantId,
                'company_id' => $context->companyId,
                'item_id' => $itemId,
                'bin_id' => $binId,
                'move_type' => $moveType,
                'quantity_delta' => $delta,
                'unit_cost' => $unitCost !== null
                    ? number_format((float) $unitCost, 4, '.', '')
                    : number_format((float) $item->unit_cost, 4, '.', ''),
                'reference' => $reference,
                'notes' => $notes,
                'actor_user_id' => $context->userId,
                'occurred_at' => Carbon::now('UTC'),
            ]);

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: "inventory.stock.{$moveType}",
                outcome: 'allowed',
                capability: 'inventory.stock.move',
                resourceType: 'inv_stock_move',
                resourceId: (string) $move->id,
                correlationId: $context->correlationId,
                metadata: ['item_id' => $itemId, 'delta' => $delta],
            );

            return $move;
        });
    }
}
