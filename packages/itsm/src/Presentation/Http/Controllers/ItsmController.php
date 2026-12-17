<?php

declare(strict_types=1);

namespace Nubicus\Itsm\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ItsmController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'changes' => DB::table('itsm_changes')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'cmdb' => DB::table('itsm_cmdb_items')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeChange(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['title' => ['required', 'string', 'max:160'], 'risk_level' => ['sometimes', 'string', 'max:24']]);
        $count = DB::table('itsm_changes')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('itsm_changes')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'change_number' => sprintf('CHG-%05d', $count + 1),
            'title' => $v['title'], 'risk_level' => $v['risk_level'] ?? 'medium', 'status' => 'requested',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('itsm_changes')->find($id)], 201);
    }

    public function updateChangeStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['requested', 'approved', 'deployed'])]]);
        DB::table('itsm_changes')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeCmdb(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'ci_name' => ['required', 'string', 'max:150'],
            'ci_type' => ['sometimes', 'string', 'max:60'],
            'seats_or_units' => ['sometimes', 'integer', 'min:1'],
        ]);

        $id = DB::table('itsm_cmdb_items')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'ci_name' => $v['ci_name'], 'ci_type' => $v['ci_type'] ?? 'software_license',
            'seats_or_units' => (int) ($v['seats_or_units'] ?? 1), 'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('itsm_cmdb_items')->find($id)], 201);
    }

    public function retireCmdb(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('itsm_cmdb_items')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'retired', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'retired']);
    }
}
