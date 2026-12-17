<?php

declare(strict_types=1);

namespace Nubicus\Agency\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class AgencyController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $brands = DB::table('agy_brand_kits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $content = DB::table('agy_content_calendar')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $ads = DB::table('agy_ad_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $seo = DB::table('agy_seo_keywords')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderBy('current_rank')->get();
        $influencers = DB::table('agy_influencers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $retainers = DB::table('agy_retainers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $briefs = DB::table('agy_briefs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();

        $totalSpend = (float) $ads->sum('ad_spend');
        $totalRev = (float) $ads->sum('revenue_attributed');
        $blendedRoas = $totalSpend > 0 ? round($totalRev / $totalSpend, 2) : 0.0;

        return response()->json([
            'brand_kits' => $brands,
            'content_calendar' => $content,
            'ad_campaigns' => $ads,
            'seo_keywords' => $seo,
            'influencers' => $influencers,
            'retainers' => $retainers,
            'briefs' => $briefs,
            'kpis' => [
                'brand_kits' => $brands->count(),
                'pending_client_review' => $content->where('status', 'client_review')->count(),
                'total_ad_spend' => $totalSpend,
                'blended_roas' => $blendedRoas,
                'top_10_keywords' => $seo->where('current_rank', '<=', 10)->count(),
                'retainer_mrr' => (float) $retainers->where('status', '!=', 'paused')->sum('monthly_fee'),
                'open_briefs' => $briefs->where('status', '!=', 'final_approved')->count(),
            ],
        ]);
    }

    public function storeBrandKit(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'secondary_color' => ['nullable', 'string', 'max:20'],
            'typography' => ['nullable', 'string', 'max:120'],
            'tone_of_voice' => ['nullable', 'string', 'max:180'],
        ]);
        $id = DB::table('agy_brand_kits')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'primary_color' => $v['primary_color'] ?? '#E00000',
            'secondary_color' => $v['secondary_color'] ?? '#0B0D12',
            'typography' => $v['typography'] ?? 'Inter / Space Grotesk',
            'tone_of_voice' => $v['tone_of_voice'] ?? 'Bold, modern, authoritative',
            'version' => 'v1.0',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_brand_kits')->find($id)], 201);
    }

    public function bumpBrandVersion(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $bk = DB::table('agy_brand_kits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $bk) {
            return response()->json(['message' => 'Brand kit not found.'], 404);
        }
        $num = (float) ltrim((string) $bk->version, 'vV');
        DB::table('agy_brand_kits')->where('id', $id)->update(['version' => 'v'.number_format($num + 0.1, 1), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('agy_brand_kits')->find($id)]);
    }

    public function storeContent(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'channel' => ['sometimes', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:180'],
            'format' => ['nullable', 'string', 'max:40'],
            'scheduled_date' => ['nullable', 'date'],
        ]);
        $id = DB::table('agy_content_calendar')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'channel' => $v['channel'] ?? 'Instagram',
            'title' => $v['title'],
            'format' => $v['format'] ?? 'Reel / Video',
            'scheduled_date' => $v['scheduled_date'] ?? now('UTC')->addDays(2)->format('Y-m-d'),
            'status' => 'client_review',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_content_calendar')->find($id)], 201);
    }

    public function updateContentStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['draft', 'client_review', 'approved', 'published'])]]);
        DB::table('agy_content_calendar')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeAdCampaign(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'platform' => ['sometimes', 'string', 'max:40'],
            'campaign_name' => ['required', 'string', 'max:180'],
            'ad_spend' => ['required', 'numeric', 'min:0'],
            'revenue_attributed' => ['sometimes', 'numeric', 'min:0'],
            'clicks' => ['sometimes', 'integer', 'min:0'],
            'conversions' => ['sometimes', 'integer', 'min:0'],
        ]);
        $id = DB::table('agy_ad_campaigns')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'platform' => $v['platform'] ?? 'Meta Ads',
            'campaign_name' => $v['campaign_name'],
            'ad_spend' => number_format((float) $v['ad_spend'], 4, '.', ''),
            'impressions' => ((int) ($v['clicks'] ?? 250)) * 28,
            'clicks' => (int) ($v['clicks'] ?? 250),
            'conversions' => (int) ($v['conversions'] ?? 15),
            'revenue_attributed' => number_format((float) ($v['revenue_attributed'] ?? 0), 4, '.', ''),
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_ad_campaigns')->find($id)], 201);
    }

    public function logAdConversion(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['add_revenue' => ['required', 'numeric', 'min:0'], 'add_conversions' => ['sometimes', 'integer', 'min:1']]);
        $ad = DB::table('agy_ad_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $ad) {
            return response()->json(['message' => 'Ad campaign not found.'], 404);
        }
        DB::table('agy_ad_campaigns')->where('id', $id)->update([
            'conversions' => (int) $ad->conversions + (int) ($v['add_conversions'] ?? 1),
            'revenue_attributed' => number_format((float) $ad->revenue_attributed + (float) $v['add_revenue'], 4, '.', ''),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_ad_campaigns')->find($id)]);
    }

    public function storeSeoKeyword(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'keyword' => ['required', 'string', 'max:160'],
            'monthly_volume' => ['sometimes', 'integer', 'min:0'],
            'current_rank' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'target_rank' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $id = DB::table('agy_seo_keywords')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'keyword' => $v['keyword'],
            'monthly_volume' => (int) ($v['monthly_volume'] ?? 2400),
            'current_rank' => (int) ($v['current_rank'] ?? 18),
            'target_rank' => (int) ($v['target_rank'] ?? 3),
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_seo_keywords')->find($id)], 201);
    }

    public function updateSeoRank(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['current_rank' => ['required', 'integer', 'min:1', 'max:100']]);
        DB::table('agy_seo_keywords')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['current_rank' => (int) $v['current_rank'], 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('agy_seo_keywords')->find($id)]);
    }

    public function storeInfluencer(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'creator_handle' => ['required', 'string', 'max:120'],
            'platform' => ['sometimes', 'string', 'max:40'],
            'followers_k' => ['sometimes', 'integer', 'min:1'],
            'client_name' => ['required', 'string', 'max:150'],
            'deliverable' => ['required', 'string', 'max:180'],
            'fee' => ['required', 'numeric', 'min:0'],
        ]);
        $id = DB::table('agy_influencers')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'creator_handle' => $v['creator_handle'],
            'platform' => $v['platform'] ?? 'Instagram',
            'followers_k' => (int) ($v['followers_k'] ?? 85),
            'client_name' => $v['client_name'],
            'deliverable' => $v['deliverable'],
            'fee' => number_format((float) $v['fee'], 4, '.', ''),
            'status' => 'shortlisted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_influencers')->find($id)], 201);
    }

    public function updateInfluencerStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['shortlisted', 'contracted', 'live', 'paid'])]]);
        DB::table('agy_influencers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function toggleAdStatus(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $ad = DB::table('agy_ad_campaigns')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $ad) {
            return response()->json(['message' => 'Ad campaign not found.'], 404);
        }
        $next = $ad->status === 'active' ? 'paused' : 'active';
        DB::table('agy_ad_campaigns')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('agy_ad_campaigns')->find($id)]);
    }

    public function storeRetainer(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'scope_tier' => ['sometimes', Rule::in(['full_service', 'branding', 'performance_ads', 'social_media', 'seo'])],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'contracted_hours' => ['required', 'numeric', 'min:1'],
            'account_lead' => ['required', 'string', 'max:120'],
        ]);
        $id = DB::table('agy_retainers')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'scope_tier' => $v['scope_tier'] ?? 'full_service',
            'monthly_fee' => number_format((float) $v['monthly_fee'], 4, '.', ''),
            'contracted_hours' => number_format((float) $v['contracted_hours'], 2, '.', ''),
            'hours_logged' => '0.00',
            'account_lead' => $v['account_lead'],
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_retainers')->find($id)], 201);
    }

    public function logRetainerHours(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['add_hours' => ['required', 'numeric', 'min:0.5']]);
        $ret = DB::table('agy_retainers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $ret) {
            return response()->json(['message' => 'Retainer not found.'], 404);
        }
        $newHrs = (float) $ret->hours_logged + (float) $v['add_hours'];
        $status = $newHrs > (float) $ret->contracted_hours ? 'over_serviced' : 'active';
        DB::table('agy_retainers')->where('id', $id)->update([
            'hours_logged' => number_format($newHrs, 2, '.', ''),
            'status' => $status,
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_retainers')->find($id)]);
    }

    public function storeBrief(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'asset_type' => ['nullable', 'string', 'max:60'],
            'designer' => ['required', 'string', 'max:120'],
        ]);
        $count = DB::table('agy_briefs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('agy_briefs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'brief_code' => sprintf('BRF-%04d', $count + 1),
            'client_name' => $v['client_name'],
            'title' => $v['title'],
            'asset_type' => $v['asset_type'] ?? 'Brand Identity',
            'designer' => $v['designer'],
            'revision_round' => 1,
            'status' => 'in_design',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('agy_briefs')->find($id)], 201);
    }

    public function updateBrief(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'action' => ['required', Rule::in(['revision', 'approve'])],
        ]);
        $brief = DB::table('agy_briefs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $brief) {
            return response()->json(['message' => 'Brief not found.'], 404);
        }
        if ($v['action'] === 'revision') {
            DB::table('agy_briefs')->where('id', $id)->update([
                'revision_round' => ((int) $brief->revision_round) + 1,
                'status' => 'client_feedback',
                'updated_at' => now('UTC'),
            ]);
        } else {
            DB::table('agy_briefs')->where('id', $id)->update([
                'status' => 'final_approved',
                'updated_at' => now('UTC'),
            ]);
        }

        return response()->json(['data' => DB::table('agy_briefs')->find($id)]);
    }
}
