<?php

declare(strict_types=1);

namespace Nubicus\Construction\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ConstructionController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $sites = DB::table('con_sites')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $boq = DB::table('con_boq_items as b')
            ->leftJoin('con_sites as s', 's.id', '=', 'b.site_id')
            ->where('b.tenant_id', $ctx->tenantId)->where('b.company_id', $ctx->companyId)
            ->select(['b.*', 's.site_code', 's.project_name'])
            ->orderByDesc('b.id')->get();
        $logs = DB::table('con_daily_logs as l')
            ->leftJoin('con_sites as s', 's.id', '=', 'l.site_id')
            ->where('l.tenant_id', $ctx->tenantId)->where('l.company_id', $ctx->companyId)
            ->select(['l.*', 's.site_code', 's.project_name'])
            ->orderByDesc('l.id')->limit(50)->get();
        $rfis = DB::table('con_rfis as r')
            ->leftJoin('con_sites as s', 's.id', '=', 'r.site_id')
            ->where('r.tenant_id', $ctx->tenantId)->where('r.company_id', $ctx->companyId)
            ->select(['r.*', 's.site_code', 's.project_name'])
            ->orderByDesc('r.id')->get();
        $vos = DB::table('con_variation_orders as v')
            ->leftJoin('con_sites as s', 's.id', '=', 'v.site_id')
            ->where('v.tenant_id', $ctx->tenantId)->where('v.company_id', $ctx->companyId)
            ->select(['v.*', 's.site_code', 's.project_name'])
            ->orderByDesc('v.id')->get();
        $materials = DB::table('con_material_requests as m')
            ->leftJoin('con_sites as s', 's.id', '=', 'm.site_id')
            ->where('m.tenant_id', $ctx->tenantId)->where('m.company_id', $ctx->companyId)
            ->select(['m.*', 's.site_code', 's.project_name'])
            ->orderByDesc('m.id')->get();
        $snags = DB::table('con_snags as sn')
            ->leftJoin('con_sites as s', 's.id', '=', 'sn.site_id')
            ->where('sn.tenant_id', $ctx->tenantId)->where('sn.company_id', $ctx->companyId)
            ->select(['sn.*', 's.site_code', 's.project_name'])
            ->orderByDesc('sn.id')->get();

        return response()->json([
            'sites' => $sites,
            'boq' => $boq,
            'daily_logs' => $logs,
            'rfis' => $rfis,
            'variation_orders' => $vos,
            'material_requests' => $materials,
            'snags' => $snags,
            'kpis' => [
                'active_sites' => $sites->where('status', 'active')->count(),
                'total_contract_value' => (float) $sites->sum('contract_value'),
                'boq_estimated' => (float) $boq->sum('estimated_total'),
                'boq_actual' => (float) $boq->sum('actual_total'),
                'open_rfis' => $rfis->where('status', 'open')->count(),
                'approved_vo_value' => (float) $vos->where('status', 'approved')->sum('cost_impact'),
                'open_snags' => $snags->where('status', '!=', 'verified')->count(),
            ],
        ]);
    }

    public function storeSite(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'project_name' => ['required', 'string', 'max:160'],
            'client_name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'contract_value' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('con_sites')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('con_sites')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'site_code' => sprintf('SITE-%04d', $count + 1),
            'project_name' => $v['project_name'],
            'client_name' => $v['client_name'],
            'location' => $v['location'] ?? 'Main Site',
            'contract_value' => number_format((float) $v['contract_value'], 4, '.', ''),
            'completion_pct' => 0,
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_sites')->find($id)], 201);
    }

    public function updateSiteProgress(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'completion_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['sometimes', Rule::in(['planning', 'active', 'handover', 'completed'])],
        ]);
        $status = $v['status'] ?? ((int) $v['completion_pct'] >= 100 ? 'completed' : 'active');
        DB::table('con_sites')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['completion_pct' => (int) $v['completion_pct'], 'status' => $status, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('con_sites')->find($id)]);
    }

    public function storeBoqItem(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:20'],
            'estimated_qty' => ['required', 'numeric', 'min:0'],
            'unit_rate' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('con_boq_items')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $estTotal = (float) $v['estimated_qty'] * (float) $v['unit_rate'];
        $id = DB::table('con_boq_items')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'site_id' => $v['site_id'],
            'item_code' => sprintf('BOQ-%04d', $count + 1),
            'description' => $v['description'],
            'unit' => $v['unit'] ?? 'm3',
            'estimated_qty' => number_format((float) $v['estimated_qty'], 4, '.', ''),
            'actual_qty' => '0.0000',
            'unit_rate' => number_format((float) $v['unit_rate'], 4, '.', ''),
            'estimated_total' => number_format($estTotal, 4, '.', ''),
            'actual_total' => '0.0000',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_boq_items')->find($id)], 201);
    }

    public function logBoqActual(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['add_qty' => ['required', 'numeric', 'min:0.01']]);
        $item = DB::table('con_boq_items')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $item) {
            return response()->json(['message' => 'BOQ item not found.'], 404);
        }
        $newQty = (float) $item->actual_qty + (float) $v['add_qty'];
        $newTotal = $newQty * (float) $item->unit_rate;
        DB::table('con_boq_items')->where('id', $id)->update([
            'actual_qty' => number_format($newQty, 4, '.', ''),
            'actual_total' => number_format($newTotal, 4, '.', ''),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_boq_items')->find($id)]);
    }

    public function storeDailyLog(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['required', 'integer'],
            'supervisor' => ['required', 'string', 'max:120'],
            'manpower_count' => ['required', 'integer', 'min:0'],
            'weather' => ['nullable', 'string', 'max:60'],
            'work_summary' => ['required', 'string', 'max:1000'],
        ]);
        $id = DB::table('con_daily_logs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'site_id' => $v['site_id'],
            'log_date' => now('UTC')->format('Y-m-d'),
            'supervisor' => $v['supervisor'],
            'manpower_count' => (int) $v['manpower_count'],
            'weather' => $v['weather'] ?? 'Clear',
            'work_summary' => $v['work_summary'],
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_daily_logs')->find($id)], 201);
    }

    public function storeRfi(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'max:200'],
            'discipline' => ['sometimes', Rule::in(['structural', 'architectural', 'mep', 'civil'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);
        $count = DB::table('con_rfis')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('con_rfis')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'rfi_number' => sprintf('RFI-%05d', $count + 1),
            'site_id' => $v['site_id'] ?? null,
            'subject' => $v['subject'],
            'discipline' => $v['discipline'] ?? 'structural',
            'priority' => $v['priority'] ?? 'high',
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_rfis')->find($id)], 201);
    }

    public function answerRfi(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'response_text' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['answered', 'closed'])],
        ]);
        DB::table('con_rfis')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update([
                'response_text' => $v['response_text'] ?? 'Approved per structural drawing revision.',
                'status' => $v['status'],
                'updated_at' => now('UTC'),
            ]);

        return response()->json(['data' => DB::table('con_rfis')->find($id)]);
    }

    public function storeVariationOrder(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'reason' => ['nullable', 'string', 'max:220'],
            'cost_impact' => ['required', 'numeric'],
            'schedule_days_impact' => ['sometimes', 'integer'],
        ]);
        $count = DB::table('con_variation_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('con_variation_orders')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'vo_number' => sprintf('VO-%05d', $count + 1),
            'site_id' => $v['site_id'],
            'title' => $v['title'],
            'reason' => $v['reason'] ?? null,
            'cost_impact' => number_format((float) $v['cost_impact'], 4, '.', ''),
            'schedule_days_impact' => (int) ($v['schedule_days_impact'] ?? 0),
            'status' => 'proposed',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_variation_orders')->find($id)], 201);
    }

    public function decideVariationOrder(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $vo = DB::table('con_variation_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $vo) {
            return response()->json(['message' => 'Variation order not found.'], 404);
        }
        DB::table('con_variation_orders')->where('id', $id)->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        // Auto-adjust site contract value upon VO approval
        if ($vo->status !== 'approved' && $v['status'] === 'approved') {
            $site = DB::table('con_sites')->where('id', $vo->site_id)->first();
            if ($site) {
                $newVal = (float) $site->contract_value + (float) $vo->cost_impact;
                DB::table('con_sites')->where('id', $site->id)->update([
                    'contract_value' => number_format($newVal, 4, '.', ''),
                    'updated_at' => now('UTC'),
                ]);
            }
        }

        return response()->json(['data' => DB::table('con_variation_orders')->find($id)]);
    }

    public function storeMaterialRequest(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['required', 'integer'],
            'material_name' => ['required', 'string', 'max:160'],
            'qty' => ['required', 'numeric', 'min:0.1'],
            'unit' => ['nullable', 'string', 'max:24'],
        ]);
        $count = DB::table('con_material_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('con_material_requests')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'req_number' => sprintf('MR-%05d', $count + 1),
            'site_id' => $v['site_id'],
            'material_name' => $v['material_name'],
            'qty' => number_format((float) $v['qty'], 2, '.', ''),
            'unit' => $v['unit'] ?? 'MT',
            'status' => 'requested',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_material_requests')->find($id)], 201);
    }

    public function updateMaterialStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['requested', 'dispatched', 'delivered'])]]);
        DB::table('con_material_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeSnag(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_id' => ['required', 'integer'],
            'location_zone' => ['required', 'string', 'max:120'],
            'defect_description' => ['required', 'string', 'max:220'],
            'assigned_trade' => ['nullable', 'string', 'max:50'],
            'severity' => ['sometimes', Rule::in(['minor', 'major', 'critical'])],
        ]);
        $count = DB::table('con_snags')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('con_snags')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'snag_number' => sprintf('SNG-%05d', $count + 1),
            'site_id' => $v['site_id'],
            'location_zone' => $v['location_zone'],
            'defect_description' => $v['defect_description'],
            'assigned_trade' => $v['assigned_trade'] ?? 'civil',
            'severity' => $v['severity'] ?? 'major',
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('con_snags')->find($id)], 201);
    }

    public function updateSnagStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'rectified', 'verified'])]]);
        DB::table('con_snags')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }
}
