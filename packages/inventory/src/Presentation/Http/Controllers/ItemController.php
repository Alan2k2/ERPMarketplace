<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\Inventory\Infrastructure\Persistence\Models\BinModel;
use Nubicus\Inventory\Infrastructure\Persistence\Models\ItemModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ItemController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function bins(): JsonResponse
    {
        $ctx = $this->holder->get();

        $bins = BinModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'code', 'name', 'is_active'])
            ->orderBy('code')
            ->get();

        return response()->json(['data' => $bins]);
    }

    public function storeBin(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('inv_bins', 'code')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $bin = BinModel::query()->create([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'code' => strtoupper($v['code']), 'name' => $v['name'], 'is_active' => true,
        ]);

        return response()->json(['data' => $bin], 201);
    }

    /**
     * Grouped SQL projection returning items with live stock balances (zero N+1).
     */
    public function index(): JsonResponse
    {
        $ctx = $this->holder->get();

        $rows = DB::table('inv_items as i')
            ->leftJoin('inv_stock_moves as m', function ($join) use ($ctx): void {
                $join->on('m.item_id', '=', 'i.id')
                    ->where('m.tenant_id', '=', $ctx->tenantId)
                    ->where('m.company_id', '=', $ctx->companyId);
            })
            ->where('i.tenant_id', $ctx->tenantId)
            ->where('i.company_id', $ctx->companyId)
            ->groupBy('i.id', 'i.sku', 'i.name', 'i.uom', 'i.unit_cost', 'i.currency', 'i.reorder_level', 'i.is_active')
            ->orderBy('i.sku')
            ->select([
                'i.id',
                'i.sku',
                'i.name',
                'i.uom',
                'i.unit_cost',
                'i.currency',
                'i.reorder_level',
                'i.is_active',
                DB::raw('COALESCE(SUM(m.quantity_delta), 0) as on_hand_qty'),
            ])
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('inv_items', 'sku')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:160'],
            'uom' => ['sometimes', 'string', 'max:24'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'reorder_level' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $item = ItemModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'sku' => strtoupper($validated['sku']),
            'name' => $validated['name'],
            'uom' => strtoupper($validated['uom'] ?? 'EA'),
            'unit_cost' => number_format((float) $validated['unit_cost'], 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'reorder_level' => number_format((float) ($validated['reorder_level'] ?? 0), 4, '.', ''),
            'is_active' => true,
        ]);

        return response()->json(['data' => $item], 201);
    }

    /**
     * Low-stock reorder alerts (on_hand_qty <= reorder_level).
     */
    public function reorderAlerts(): JsonResponse
    {
        $ctx = $this->holder->get();

        $rows = DB::table('inv_items as i')
            ->leftJoin('inv_stock_moves as m', function ($join) use ($ctx): void {
                $join->on('m.item_id', '=', 'i.id')
                    ->where('m.tenant_id', '=', $ctx->tenantId)
                    ->where('m.company_id', '=', $ctx->companyId);
            })
            ->where('i.tenant_id', $ctx->tenantId)
            ->where('i.company_id', $ctx->companyId)
            ->groupBy('i.id', 'i.sku', 'i.name', 'i.uom', 'i.reorder_level')
            ->select([
                'i.id', 'i.sku', 'i.name', 'i.uom', 'i.reorder_level',
                DB::raw('COALESCE(SUM(m.quantity_delta), 0) as on_hand_qty'),
            ])
            ->get()
            ->filter(fn ($r) => (float) $r->on_hand_qty <= (float) $r->reorder_level)
            ->values();

        return response()->json(['data' => $rows]);
    }
}
