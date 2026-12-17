<?php

declare(strict_types=1);

namespace Nubicus\Marketing\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class MarketingController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'campaigns' => DB::table('mkt_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'surveys' => DB::table('mkt_surveys')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeCampaign(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['sometimes', 'string', 'max:40'],
            'budget' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $id = DB::table('mkt_campaigns')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'name' => $v['name'], 'channel' => $v['channel'] ?? 'email',
            'budget' => number_format((float) ($v['budget'] ?? 0), 4, '.', ''),
            'leads_generated' => 0, 'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('mkt_campaigns')->find($id)], 201);
    }

    public function storeSurvey(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:140'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:300'],
        ]);

        $id = DB::table('mkt_surveys')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'customer_name' => $v['customer_name'], 'rating' => (int) $v['rating'],
            'comment' => $v['comment'] ?? null,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('mkt_surveys')->find($id)], 201);
    }

    public function addCampaignLead(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('mkt_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->increment('leads_generated');

        return response()->json(['data' => DB::table('mkt_campaigns')->find($id)]);
    }

    public function completeCampaign(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('mkt_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'completed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'completed']);
    }
}
