<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Nubicus\Inventory\Application\UseCases\ReceivePurchaseOrder;
use Nubicus\Inventory\Infrastructure\Persistence\Models\BinModel;
use Nubicus\Inventory\Infrastructure\Persistence\Models\ItemModel;
use Nubicus\Inventory\Infrastructure\Persistence\Models\PurchaseOrderModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class PurchaseOrderController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly ReceivePurchaseOrder $receivePo,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $orders = PurchaseOrderModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'tenant_id', 'company_id', 'po_number', 'supplier_name',
                'item_id', 'bin_id', 'quantity', 'unit_cost', 'total_cost',
                'currency', 'status', 'received_at', 'created_at',
            ])
            ->with([
                'item' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'sku', 'name', 'uom']),
                'bin' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'code', 'name']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'supplier_name' => ['required', 'string', 'max:150'],
            'item_id' => ['required', 'integer'],
            'bin_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $itemOk = ItemModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['item_id'])
            ->exists();

        $binOk = BinModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['bin_id'])
            ->exists();

        if (! $itemOk || ! $binOk) {
            return response()->json(['error' => 'invalid_scope_reference', 'message' => 'Item or bin not found in active scope.'], 422);
        }

        $count = PurchaseOrderModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->count();

        $qty = number_format((float) $validated['quantity'], 4, '.', '');
        $unitCost = number_format((float) $validated['unit_cost'], 4, '.', '');
        $totalCost = bcmul($qty, $unitCost, 4);

        $po = PurchaseOrderModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'po_number' => sprintf('PO-%06d', $count + 1),
            'supplier_name' => $validated['supplier_name'],
            'item_id' => (int) $validated['item_id'],
            'bin_id' => (int) $validated['bin_id'],
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'status' => 'draft',
        ]);

        return response()->json(['data' => $po], 201);
    }

    public function receive(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        try {
            $po = $this->receivePo->execute($ctx, $id);

            return response()->json(['data' => $po]);
        } catch (DomainException $e) {
            return response()->json(['error' => 'po_receive_rejected', 'message' => $e->getMessage()], 422);
        }
    }
}
