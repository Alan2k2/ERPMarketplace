<?php

declare(strict_types=1);

namespace Nubicus\Ehs\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class EhsController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'incidents' => DB::table('ehs_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'emissions' => DB::table('ehs_emissions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeIncident(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['title' => ['required', 'string', 'max:160'], 'severity' => ['sometimes', 'string', 'max:24']]);
        $count = DB::table('ehs_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('ehs_incidents')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'incident_code' => sprintf('EHS-%05d', $count + 1),
            'title' => $v['title'], 'severity' => $v['severity'] ?? 'medium', 'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('ehs_incidents')->find($id)], 201);
    }

    public function closeIncident(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('ehs_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'closed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'closed']);
    }

    public function storeEmission(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'scope_type' => ['sometimes', 'string', 'max:24'],
            'source' => ['required', 'string', 'max:140'],
            'co2e_kg' => ['required', 'numeric', 'gt:0'],
            'period' => ['required', 'string', 'max:32'],
        ]);

        $id = DB::table('ehs_emissions')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'scope_type' => $v['scope_type'] ?? 'scope_2', 'source' => $v['source'],
            'co2e_kg' => number_format((float) $v['co2e_kg'], 4, '.', ''), 'period' => $v['period'],
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('ehs_emissions')->find($id)], 201);
    }
}
