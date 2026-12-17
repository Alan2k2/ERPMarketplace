<?php

declare(strict_types=1);

namespace Nubicus\Legal\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class LegalController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'contracts' => DB::table('leg_contracts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'cases' => DB::table('leg_cases')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeContract(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'counterparty' => ['required', 'string', 'max:150'],
            'value' => ['sometimes', 'numeric', 'min:0'],
            'renewal_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $count = DB::table('leg_contracts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('leg_contracts')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'contract_number' => sprintf('CTR-%05d', $count + 1),
            'title' => $v['title'], 'counterparty' => $v['counterparty'],
            'value' => number_format((float) ($v['value'] ?? 0), 4, '.', ''),
            'renewal_date' => $v['renewal_date'] ?? null, 'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('leg_contracts')->find($id)], 201);
    }

    public function renewContract(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('leg_contracts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'renewed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'renewed']);
    }

    public function storeCase(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['title' => ['required', 'string', 'max:160'], 'counsel' => ['nullable', 'string', 'max:120']]);
        $count = DB::table('leg_cases')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('leg_cases')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'case_number' => sprintf('LEG-%05d', $count + 1),
            'title' => $v['title'], 'counsel' => $v['counsel'] ?? null, 'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('leg_cases')->find($id)], 201);
    }

    public function closeCase(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('leg_cases')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'closed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'closed']);
    }

    public function expireContract(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('leg_contracts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'expired', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'expired']);
    }
}
