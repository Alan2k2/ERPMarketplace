<?php

declare(strict_types=1);

namespace Nubicus\Subcontract\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class SubcontractController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $subs = DB::table('sub_contractors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $bills = DB::table('sub_ra_bills as b')
            ->leftJoin('sub_contractors as s', 's.id', '=', 'b.subcontractor_id')
            ->where('b.tenant_id', $ctx->tenantId)->where('b.company_id', $ctx->companyId)
            ->select(['b.*', 's.sub_code', 's.company_name as subcontractor_name', 's.trade'])
            ->orderByDesc('b.id')->get();
        $equip = DB::table('sub_equipment_logs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $muster = DB::table('sub_muster_rolls as m')
            ->leftJoin('sub_contractors as s', 's.id', '=', 'm.subcontractor_id')
            ->where('m.tenant_id', $ctx->tenantId)->where('m.company_id', $ctx->companyId)
            ->select(['m.*', 's.company_name as subcontractor_name', 's.trade'])
            ->orderByDesc('m.id')->limit(60)->get();

        return response()->json([
            'subcontractors' => $subs,
            'ra_bills' => $bills,
            'equipment_logs' => $equip,
            'muster_rolls' => $muster,
            'kpis' => [
                'active_subcontractors' => $subs->where('status', 'active')->count(),
                'total_retention_held' => (float) $bills->where('retention_released', false)->sum('retention_held'),
                'pending_ra_payable' => (float) $bills->whereIn('status', ['submitted', 'certified'])->sum('net_payable'),
                'equipment_cost' => (float) $equip->sum('total_cost'),
                'muster_wage_total' => (float) $muster->sum('daily_wage_total'),
            ],
        ]);
    }

    public function storeSubcontractor(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'trade' => ['sometimes', Rule::in(['civil', 'electrical', 'plumbing', 'hvac', 'steel', 'finishing'])],
            'contract_value' => ['required', 'numeric', 'min:0'],
            'retention_pct' => ['sometimes', 'numeric', 'min:0', 'max:30'],
        ]);
        $count = DB::table('sub_contractors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('sub_contractors')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'sub_code' => sprintf('SUB-%04d', $count + 1),
            'company_name' => $v['company_name'],
            'trade' => $v['trade'] ?? 'civil',
            'contract_value' => number_format((float) $v['contract_value'], 4, '.', ''),
            'retention_pct' => number_format((float) ($v['retention_pct'] ?? 5.0), 2, '.', ''),
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('sub_contractors')->find($id)], 201);
    }

    public function storeRaBill(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'subcontractor_id' => ['required', 'integer'],
            'site_name' => ['required', 'string', 'max:150'],
            'work_certified_amount' => ['required', 'numeric', 'min:0.01'],
        ]);
        $sub = DB::table('sub_contractors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $v['subcontractor_id'])->first();
        if (! $sub) {
            return response()->json(['message' => 'Subcontractor not found.'], 404);
        }
        $gross = (float) $v['work_certified_amount'];
        $retPct = (float) $sub->retention_pct;
        $retention = round($gross * ($retPct / 100), 4);
        $net = $gross - $retention;

        $count = DB::table('sub_ra_bills')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('sub_ra_bills')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'ra_number' => sprintf('RA-%05d', $count + 1),
            'subcontractor_id' => $v['subcontractor_id'],
            'site_name' => $v['site_name'],
            'work_certified_amount' => number_format($gross, 4, '.', ''),
            'retention_held' => number_format($retention, 4, '.', ''),
            'net_payable' => number_format($net, 4, '.', ''),
            'status' => 'submitted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('sub_ra_bills')->find($id)], 201);
    }

    public function updateRaBillStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['submitted', 'certified', 'paid'])]]);
        DB::table('sub_ra_bills')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeEquipmentLog(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'site_name' => ['required', 'string', 'max:150'],
            'equipment_name' => ['required', 'string', 'max:150'],
            'operator_name' => ['required', 'string', 'max:120'],
            'hours_used' => ['required', 'numeric', 'min:0.5'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
        ]);
        $total = (float) $v['hours_used'] * (float) $v['hourly_rate'];
        $id = DB::table('sub_equipment_logs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'site_name' => $v['site_name'],
            'equipment_name' => $v['equipment_name'],
            'operator_name' => $v['operator_name'],
            'hours_used' => number_format((float) $v['hours_used'], 2, '.', ''),
            'hourly_rate' => number_format((float) $v['hourly_rate'], 4, '.', ''),
            'total_cost' => number_format($total, 4, '.', ''),
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('sub_equipment_logs')->find($id)], 201);
    }

    public function releaseEquipment(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('sub_equipment_logs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'released', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'released']);
    }

    public function releaseRetention(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('sub_ra_bills')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['retention_released' => true, 'updated_at' => now('UTC')]);
        if ($updated === 0) {
            return response()->json(['message' => 'RA bill not found.'], 404);
        }

        return response()->json(['retention_released' => true]);
    }

    public function toggleSubcontractorStatus(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $sub = DB::table('sub_contractors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $sub) {
            return response()->json(['message' => 'Subcontractor not found.'], 404);
        }
        $next = $sub->status === 'active' ? 'suspended' : 'active';
        DB::table('sub_contractors')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('sub_contractors')->find($id)]);
    }

    public function storeMusterRoll(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'subcontractor_id' => ['required', 'integer'],
            'site_name' => ['required', 'string', 'max:150'],
            'skilled_workers' => ['required', 'integer', 'min:0'],
            'unskilled_workers' => ['required', 'integer', 'min:0'],
            'daily_wage_total' => ['required', 'numeric', 'min:0'],
        ]);
        $id = DB::table('sub_muster_rolls')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'subcontractor_id' => $v['subcontractor_id'],
            'site_name' => $v['site_name'],
            'work_date' => now('UTC')->format('Y-m-d'),
            'skilled_workers' => (int) $v['skilled_workers'],
            'unskilled_workers' => (int) $v['unskilled_workers'],
            'daily_wage_total' => number_format((float) $v['daily_wage_total'], 4, '.', ''),
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('sub_muster_rolls')->find($id)], 201);
    }
}
