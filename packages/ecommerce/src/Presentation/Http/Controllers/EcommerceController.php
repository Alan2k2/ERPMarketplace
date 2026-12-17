<?php

declare(strict_types=1);

namespace Nubicus\Ecommerce\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class EcommerceController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'orders' => DB::table('ecom_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'subscriptions' => DB::table('ecom_subscriptions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'coupons' => DB::table('ecom_coupons')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'channel' => ['sometimes', 'string', 'max:40'],
            'total_amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $count = DB::table('ecom_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('ecom_orders')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'order_number' => sprintf('WEB-%05d', $count + 1),
            'customer_name' => $v['customer_name'], 'channel' => $v['channel'] ?? 'web',
            'total_amount' => number_format((float) $v['total_amount'], 4, '.', ''),
            'currency' => 'USD', 'status' => 'paid',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('ecom_orders')->find($id)], 201);
    }

    public function updateOrderStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['paid', 'shipped', 'delivered'])]]);
        DB::table('ecom_orders')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeSubscription(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'plan_name' => ['required', 'string', 'max:100'],
            'monthly_price' => ['required', 'numeric', 'gt:0'],
        ]);

        $id = DB::table('ecom_subscriptions')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'customer_name' => $v['customer_name'], 'plan_name' => $v['plan_name'],
            'monthly_price' => number_format((float) $v['monthly_price'], 4, '.', ''),
            'currency' => 'USD', 'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('ecom_subscriptions')->find($id)], 201);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'discount_percent' => ['required', 'numeric', 'min:1', 'max:90'],
        ]);

        $id = DB::table('ecom_coupons')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'code' => strtoupper($v['code']),
            'discount_percent' => number_format((float) $v['discount_percent'], 2, '.', ''),
            'redemptions' => 0, 'is_active' => true,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('ecom_coupons')->find($id)], 201);
    }

    public function redeemCoupon(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('ecom_coupons')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->increment('redemptions');

        return response()->json(['data' => DB::table('ecom_coupons')->find($id)]);
    }

    public function cancelSubscription(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('ecom_subscriptions')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'cancelled', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'cancelled']);
    }
}
