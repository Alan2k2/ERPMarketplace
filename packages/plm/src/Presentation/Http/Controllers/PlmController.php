<?php

declare(strict_types=1);

namespace Nubicus\Plm\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class PlmController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $products = DB::table('plm_products')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $ecos = DB::table('plm_ecos as e')
            ->leftJoin('plm_products as p', 'p.id', '=', 'e.product_id')
            ->where('e.tenant_id', $ctx->tenantId)->where('e.company_id', $ctx->companyId)
            ->select(['e.*', 'p.sku_code', 'p.name as product_name'])
            ->orderByDesc('e.id')->get();

        return response()->json([
            'products' => $products,
            'ecos' => $ecos,
            'kpis' => [
                'in_production' => $products->where('stage', 'production')->count(),
                'in_rd' => $products->whereIn('stage', ['concept', 'prototype', 'pilot'])->count(),
                'open_ecos' => $ecos->where('status', '!=', 'implemented')->count(),
            ],
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'stage' => ['sometimes', Rule::in(['concept', 'prototype', 'pilot', 'production', 'eol'])],
            'owner_name' => ['nullable', 'string', 'max:120'],
        ]);
        $count = DB::table('plm_products')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('plm_products')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'sku_code' => sprintf('PRD-%04d', $count + 1),
            'name' => $v['name'],
            'stage' => $v['stage'] ?? 'concept',
            'revision' => 'Rev-A',
            'owner_name' => $v['owner_name'] ?? 'R&D Engineering',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('plm_products')->find($id)], 201);
    }

    public function advanceStage(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['stage' => ['required', Rule::in(['concept', 'prototype', 'pilot', 'production', 'eol'])]]);
        DB::table('plm_products')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['stage' => $v['stage'], 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('plm_products')->find($id)]);
    }

    public function storeEco(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'reason' => ['nullable', 'string', 'max:220'],
        ]);
        $count = DB::table('plm_ecos')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('plm_ecos')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'eco_number' => sprintf('ECO-%05d', $count + 1),
            'product_id' => $v['product_id'] ?? null,
            'title' => $v['title'],
            'reason' => $v['reason'] ?? null,
            'status' => 'review',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('plm_ecos')->find($id)], 201);
    }

    public function setEcoStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['review', 'approved', 'implemented'])]]);
        DB::table('plm_ecos')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function bumpRevision(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $prod = DB::table('plm_products')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $prod) {
            return response()->json(['message' => 'Product not found.'], 404);
        }
        $rev = (string) $prod->revision;
        $letter = preg_match('/Rev-([A-Z])$/', $rev, $m) ? $m[1] : 'A';
        $nextLetter = $letter === 'Z' ? 'Z' : chr(ord($letter) + 1);
        DB::table('plm_products')->where('id', $id)->update(['revision' => 'Rev-'.$nextLetter, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('plm_products')->find($id)]);
    }
}
