<?php

declare(strict_types=1);

namespace Nubicus\Consultancy\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ConsultancyController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $engagements = DB::table('cns_engagements')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $consultants = DB::table('cns_consultants')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('allocated_hrs')->get();
        $milestones = DB::table('cns_milestones as m')
            ->leftJoin('cns_engagements as e', 'e.id', '=', 'm.engagement_id')
            ->where('m.tenant_id', $ctx->tenantId)->where('m.company_id', $ctx->companyId)
            ->select(['m.*', 'e.sow_code', 'e.client_name'])
            ->orderBy('m.due_date')->get();
        $proposals = DB::table('cns_proposals')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $disbursements = DB::table('cns_disbursements as d')
            ->leftJoin('cns_engagements as e', 'e.id', '=', 'd.engagement_id')
            ->where('d.tenant_id', $ctx->tenantId)->where('d.company_id', $ctx->companyId)
            ->select(['d.*', 'e.sow_code', 'e.client_name'])
            ->orderByDesc('d.id')->get();

        $totalCap = (float) $consultants->sum('weekly_capacity_hrs');
        $totalAlloc = (float) $consultants->sum('allocated_hrs');
        $avgUtil = $totalCap > 0 ? round(($totalAlloc / $totalCap) * 100, 1) : 0.0;
        $weightedPipeline = (float) $proposals->whereIn('status', ['drafting', 'submitted', 'shortlisted'])
            ->sum(fn ($p) => (float) $p->estimated_fee * ((int) $p->win_probability_pct / 100));

        return response()->json([
            'engagements' => $engagements,
            'consultants' => $consultants,
            'milestones' => $milestones,
            'proposals' => $proposals,
            'disbursements' => $disbursements,
            'kpis' => [
                'active_engagements' => $engagements->where('status', 'active')->count(),
                'avg_utilization_pct' => $avgUtil,
                'bench_count' => $consultants->where('status', 'on_bench')->count(),
                'weighted_pipeline' => round($weightedPipeline, 2),
                'total_sow_value' => (float) $engagements->sum('contract_value'),
            ],
        ]);
    }

    public function storeEngagement(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'practice_area' => ['nullable', 'string', 'max:80'],
            'billing_model' => ['sometimes', Rule::in(['fixed_fee', 'time_and_materials', 'retainer', 'success_fee'])],
            'partner_lead' => ['required', 'string', 'max:120'],
            'contract_value' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('cns_engagements')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('cns_engagements')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'sow_code' => sprintf('SOW-%04d', $count + 1),
            'client_name' => $v['client_name'],
            'title' => $v['title'],
            'practice_area' => $v['practice_area'] ?? 'Strategy & Ops',
            'billing_model' => $v['billing_model'] ?? 'fixed_fee',
            'partner_lead' => $v['partner_lead'],
            'contract_value' => number_format((float) $v['contract_value'], 4, '.', ''),
            'billed_amount' => '0.0000',
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_engagements')->find($id)], 201);
    }

    public function storeConsultant(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'consultant_name' => ['required', 'string', 'max:120'],
            'grade' => ['nullable', 'string', 'max:50'],
            'practice_area' => ['nullable', 'string', 'max:80'],
            'hourly_bill_rate' => ['required', 'numeric', 'min:0'],
            'weekly_capacity_hrs' => ['sometimes', 'numeric', 'min:1'],
            'allocated_hrs' => ['sometimes', 'numeric', 'min:0'],
        ]);
        $cap = (float) ($v['weekly_capacity_hrs'] ?? 40);
        $alloc = (float) ($v['allocated_hrs'] ?? 0);
        $status = $alloc <= 0 ? 'on_bench' : ($alloc > $cap ? 'overbooked' : 'assigned');
        $id = DB::table('cns_consultants')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'consultant_name' => $v['consultant_name'],
            'grade' => $v['grade'] ?? 'Senior Consultant',
            'practice_area' => $v['practice_area'] ?? 'Strategy & Ops',
            'hourly_bill_rate' => number_format((float) $v['hourly_bill_rate'], 4, '.', ''),
            'weekly_capacity_hrs' => number_format($cap, 2, '.', ''),
            'allocated_hrs' => number_format($alloc, 2, '.', ''),
            'status' => $status,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_consultants')->find($id)], 201);
    }

    public function updateAllocation(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['allocated_hrs' => ['required', 'numeric', 'min:0', 'max:80']]);
        $c = DB::table('cns_consultants')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $c) {
            return response()->json(['message' => 'Consultant not found.'], 404);
        }
        $alloc = (float) $v['allocated_hrs'];
        $status = $alloc <= 0 ? 'on_bench' : ($alloc > (float) $c->weekly_capacity_hrs ? 'overbooked' : 'assigned');
        DB::table('cns_consultants')->where('id', $id)->update([
            'allocated_hrs' => number_format($alloc, 2, '.', ''),
            'status' => $status,
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_consultants')->find($id)]);
    }

    public function storeMilestone(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'engagement_id' => ['required', 'integer'],
            'deliverable_title' => ['required', 'string', 'max:180'],
            'milestone_fee' => ['required', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);
        $id = DB::table('cns_milestones')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'engagement_id' => $v['engagement_id'],
            'deliverable_title' => $v['deliverable_title'],
            'milestone_fee' => number_format((float) $v['milestone_fee'], 4, '.', ''),
            'due_date' => $v['due_date'] ?? now('UTC')->addDays(14)->format('Y-m-d'),
            'status' => 'client_review',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_milestones')->find($id)], 201);
    }

    public function updateMilestoneStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['in_progress', 'client_review', 'signed_off', 'billed'])]]);
        $m = DB::table('cns_milestones')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $m) {
            return response()->json(['message' => 'Milestone not found.'], 404);
        }
        DB::table('cns_milestones')->where('id', $id)->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        if ($m->status !== 'billed' && $v['status'] === 'billed') {
            $eng = DB::table('cns_engagements')->where('id', $m->engagement_id)->first();
            if ($eng) {
                DB::table('cns_engagements')->where('id', $eng->id)->update([
                    'billed_amount' => number_format((float) $eng->billed_amount + (float) $m->milestone_fee, 4, '.', ''),
                    'updated_at' => now('UTC'),
                ]);
            }
        }

        return response()->json(['status' => $v['status']]);
    }

    public function storeProposal(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'practice_area' => ['nullable', 'string', 'max:80'],
            'estimated_fee' => ['required', 'numeric', 'min:0'],
            'win_probability_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ]);
        $count = DB::table('cns_proposals')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('cns_proposals')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'proposal_code' => sprintf('RFP-%04d', $count + 1),
            'client_name' => $v['client_name'],
            'title' => $v['title'],
            'practice_area' => $v['practice_area'] ?? 'Digital Transformation',
            'estimated_fee' => number_format((float) $v['estimated_fee'], 4, '.', ''),
            'win_probability_pct' => (int) ($v['win_probability_pct'] ?? 60),
            'status' => 'submitted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_proposals')->find($id)], 201);
    }

    public function decideProposal(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['shortlisted', 'won', 'lost'])]]);
        DB::table('cns_proposals')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeDisbursement(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'engagement_id' => ['required', 'integer'],
            'consultant_name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);
        $id = DB::table('cns_disbursements')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'engagement_id' => $v['engagement_id'],
            'consultant_name' => $v['consultant_name'],
            'category' => $v['category'] ?? 'Client Travel',
            'amount' => number_format((float) $v['amount'], 4, '.', ''),
            'status' => 'logged',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cns_disbursements')->find($id)], 201);
    }

    public function invoiceDisbursement(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('cns_disbursements')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'invoiced', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'invoiced']);
    }
}
