<?php

declare(strict_types=1);

namespace Nubicus\Support\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class SupportController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $accounts = DB::table('cs_accounts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderBy('health_score')->get();
        $warranties = DB::table('cs_warranties')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();

        return response()->json([
            'accounts' => $accounts,
            'warranties' => $warranties,
            'kpis' => [
                'avg_health' => $accounts->count() > 0 ? round((float) $accounts->avg('health_score'), 1) : 0,
                'at_risk_accounts' => $accounts->where('renewal_status', 'at_risk')->count(),
                'open_warranties' => $warranties->whereIn('status', ['submitted', 'approved'])->count(),
            ],
        ]);
    }

    public function storeAccount(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'account_name' => ['required', 'string', 'max:150'],
            'health_score' => ['required', 'integer', 'min:0', 'max:100'],
            'tier' => ['sometimes', Rule::in(['enterprise', 'growth', 'starter'])],
            'csm_owner' => ['required', 'string', 'max:120'],
        ]);
        $status = (int) $v['health_score'] < 60 ? 'at_risk' : 'healthy';
        $id = DB::table('cs_accounts')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'account_name' => $v['account_name'],
            'health_score' => (int) $v['health_score'],
            'tier' => $v['tier'] ?? 'enterprise',
            'csm_owner' => $v['csm_owner'],
            'renewal_status' => $status,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cs_accounts')->find($id)], 201);
    }

    public function storeWarranty(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'account_name' => ['required', 'string', 'max:150'],
            'product_sku' => ['required', 'string', 'max:80'],
            'issue_summary' => ['required', 'string', 'max:220'],
        ]);
        $count = DB::table('cs_warranties')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('cs_warranties')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'claim_number' => sprintf('RMA-%05d', $count + 1),
            'account_name' => $v['account_name'],
            'product_sku' => strtoupper(trim($v['product_sku'])),
            'issue_summary' => $v['issue_summary'],
            'status' => 'submitted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cs_warranties')->find($id)], 201);
    }

    public function setWarrantyStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['approved', 'replaced', 'rejected'])]]);
        DB::table('cs_warranties')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function updateHealth(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['health_score' => ['required', 'integer', 'min:0', 'max:100']]);
        $status = (int) $v['health_score'] < 60 ? 'at_risk' : 'healthy';
        DB::table('cs_accounts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['health_score' => (int) $v['health_score'], 'renewal_status' => $status, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('cs_accounts')->find($id)]);
    }
}
