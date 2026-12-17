<?php

declare(strict_types=1);

namespace Nubicus\Risk\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class RiskController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $risks = DB::table('erm_risks')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('score')->orderByDesc('id')->get();
        $controls = DB::table('erm_controls')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();

        return response()->json([
            'risks' => $risks,
            'controls' => $controls,
            'kpis' => [
                'high_risks' => $risks->where('status', 'open')->where('score', '>=', 12)->count(),
                'open_risks' => $risks->where('status', 'open')->count(),
                'effective_controls' => $controls->where('effectiveness', 'effective')->count(),
            ],
        ]);
    }

    public function storeRisk(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['sometimes', Rule::in(['cyber', 'financial', 'operational', 'regulatory'])],
            'likelihood' => ['required', 'integer', 'min:1', 'max:5'],
            'impact' => ['required', 'integer', 'min:1', 'max:5'],
            'mitigation' => ['nullable', 'string', 'max:250'],
        ]);
        $count = DB::table('erm_risks')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $score = (int) $v['likelihood'] * (int) $v['impact'];
        $id = DB::table('erm_risks')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'risk_code' => sprintf('RSK-%04d', $count + 1),
            'title' => $v['title'],
            'category' => $v['category'] ?? 'operational',
            'likelihood' => (int) $v['likelihood'],
            'impact' => (int) $v['impact'],
            'score' => $score,
            'mitigation' => $v['mitigation'] ?? null,
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('erm_risks')->find($id)], 201);
    }

    public function setRiskStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'mitigated', 'accepted'])]]);
        DB::table('erm_risks')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeControl(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'owner_name' => ['required', 'string', 'max:120'],
            'effectiveness' => ['sometimes', Rule::in(['effective', 'partial', 'ineffective'])],
        ]);
        $count = DB::table('erm_controls')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('erm_controls')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'control_code' => sprintf('CTL-%04d', $count + 1),
            'name' => $v['name'],
            'owner_name' => $v['owner_name'],
            'effectiveness' => $v['effectiveness'] ?? 'effective',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('erm_controls')->find($id)], 201);
    }

    public function setControlEffectiveness(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['effectiveness' => ['required', Rule::in(['effective', 'partial', 'ineffective'])]]);
        DB::table('erm_controls')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['effectiveness' => $v['effectiveness'], 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('erm_controls')->find($id)]);
    }
}
