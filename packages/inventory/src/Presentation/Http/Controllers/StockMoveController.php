<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Inventory\Application\UseCases\RecordStockMove;
use Nubicus\Inventory\Infrastructure\Persistence\Models\StockMoveModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class StockMoveController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly RecordStockMove $recordStockMove,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $moves = StockMoveModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'tenant_id', 'company_id', 'item_id', 'bin_id',
                'move_type', 'quantity_delta', 'unit_cost', 'reference', 'notes', 'occurred_at',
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

        return response()->json($moves);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
            'bin_id' => ['required', 'integer'],
            'move_type' => ['required', Rule::in(['receive', 'issue', 'adjust'])],
            'quantity' => ['required', 'numeric'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $move = $this->recordStockMove->execute(
                context: $ctx,
                itemId: (int) $validated['item_id'],
                binId: (int) $validated['bin_id'],
                moveType: $validated['move_type'],
                quantity: (string) $validated['quantity'],
                unitCost: isset($validated['unit_cost']) ? (string) $validated['unit_cost'] : null,
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            );

            return response()->json(['data' => $move], 201);
        } catch (DomainException $e) {
            return response()->json(['error' => 'stock_move_rejected', 'message' => $e->getMessage()], 422);
        }
    }
}
