<?php

declare(strict_types=1);

namespace Nubicus\Qms\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class QmsController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function index(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'data' => DB::table('qms_ncrs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['title' => ['required', 'string', 'max:160'], 'severity' => ['sometimes', Rule::in(['minor', 'major', 'critical'])], 'capa_action' => ['nullable', 'string', 'max:220']]);
        $count = DB::table('qms_ncrs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('qms_ncrs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'ncr_number' => sprintf('NCR-%05d', $count + 1), 'title' => $v['title'],
            'severity' => $v['severity'] ?? 'major', 'capa_action' => $v['capa_action'] ?? null,
            'status' => 'open', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('qms_ncrs')->find($id)], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'capa_in_progress', 'closed'])]]);
        DB::table('qms_ncrs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function audits(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('qms_audits')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        $completed = $rows->whereIn('status', ['passed', 'failed']);
        $avgScore = $completed->count() > 0 ? round((float) $completed->avg('score'), 1) : 0;

        return response()->json([
            'data' => $rows,
            'kpis' => [
                'total_audits' => $rows->count(),
                'passed' => $rows->where('status', 'passed')->count(),
                'avg_score' => $avgScore,
            ],
        ]);
    }

    public function storeAudit(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'standard' => ['nullable', 'string', 'max:80'],
            'scope' => ['required', 'string', 'max:180'],
            'auditor' => ['required', 'string', 'max:120'],
        ]);
        $count = DB::table('qms_audits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('qms_audits')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'audit_code' => sprintf('AUD-%05d', $count + 1),
            'standard' => $v['standard'] ?? 'ISO 9001:2015',
            'scope' => $v['scope'],
            'auditor' => $v['auditor'],
            'score' => 0,
            'status' => 'scheduled',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('qms_audits')->find($id)], 201);
    }

    public function completeAudit(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $status = (int) $v['score'] >= 80 ? 'passed' : 'failed';
        $updated = DB::table('qms_audits')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->update([
                'score' => (int) $v['score'],
                'status' => $status,
                'updated_at' => now('UTC'),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Audit not found.'], 404);
        }

        return response()->json(['data' => DB::table('qms_audits')->find($id)]);
    }
}
