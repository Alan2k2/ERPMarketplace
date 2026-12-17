<?php

declare(strict_types=1);

namespace Nubicus\Billing\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class BillingController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $plans = DB::table('bill_plans')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $meters = DB::table('bill_meters')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();

        return response()->json([
            'plans' => $plans,
            'meters' => $meters,
            'kpis' => [
                'active_plans' => $plans->where('status', 'active')->count(),
                'unbilled_total' => (float) $meters->where('status', 'unbilled')->sum('total_charge'),
                'invoiced_total' => (float) $meters->where('status', 'invoiced')->sum('total_charge'),
            ],
        ]);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'billing_cycle' => ['sometimes', Rule::in(['monthly', 'quarterly', 'annual'])],
            'base_price' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('bill_plans')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('bill_plans')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'plan_code' => sprintf('PLN-%04d', $count + 1),
            'name' => $v['name'],
            'billing_cycle' => $v['billing_cycle'] ?? 'monthly',
            'base_price' => number_format((float) $v['base_price'], 4, '.', ''),
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('bill_plans')->find($id)], 201);
    }

    public function storeMeter(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'metric_name' => ['required', 'string', 'max:100'],
            'units_used' => ['required', 'numeric', 'min:0'],
            'unit_rate' => ['required', 'numeric', 'min:0'],
        ]);
        $total = (float) $v['units_used'] * (float) $v['unit_rate'];
        $id = DB::table('bill_meters')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'customer_name' => $v['customer_name'],
            'metric_name' => $v['metric_name'],
            'units_used' => number_format((float) $v['units_used'], 4, '.', ''),
            'unit_rate' => number_format((float) $v['unit_rate'], 4, '.', ''),
            'total_charge' => number_format($total, 4, '.', ''),
            'status' => 'unbilled',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('bill_meters')->find($id)], 201);
    }

    public function invoiceMeter(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('bill_meters')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'invoiced', 'updated_at' => now('UTC')]);
        if ($updated === 0) {
            return response()->json(['message' => 'Meter record not found.'], 404);
        }

        return response()->json(['data' => DB::table('bill_meters')->find($id)]);
    }

    public function togglePlan(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $plan = DB::table('bill_plans')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        $next = $plan->status === 'active' ? 'archived' : 'active';
        DB::table('bill_plans')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('bill_plans')->find($id)]);
    }

    public function invoiceAllMeters(): JsonResponse
    {
        $ctx = $this->holder->get();
        $count = DB::table('bill_meters')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('status', 'unbilled')
            ->update(['status' => 'invoiced', 'updated_at' => now('UTC')]);

        return response()->json(['invoiced_count' => $count]);
    }
}
