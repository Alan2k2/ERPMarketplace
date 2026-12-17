<?php

declare(strict_types=1);

namespace Nubicus\Assets\Presentation\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Nubicus\Assets\Infrastructure\Persistence\Models\AssetModel;
use Nubicus\Assets\Infrastructure\Persistence\Models\ComplianceObligationModel;
use Nubicus\Assets\Infrastructure\Persistence\Models\WorkflowRuleModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class AssetsGovernanceController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function assets(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = AssetModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeAsset(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'asset_tag' => [
                'required', 'string', 'max:48',
                Rule::unique('ast_assets', 'asset_tag')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['sometimes', Rule::in(['equipment', 'it', 'facility', 'vehicle'])],
            'acquisition_cost' => ['required', 'numeric', 'gt:0'],
            'annual_depreciation_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $asset = AssetModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'asset_tag' => strtoupper($validated['asset_tag']),
            'name' => $validated['name'],
            'category' => $validated['category'] ?? 'equipment',
            'acquisition_cost' => number_format((float) $validated['acquisition_cost'], 4, '.', ''),
            'accumulated_depreciation' => '0.0000',
            'annual_depreciation_rate' => number_format((float) ($validated['annual_depreciation_rate'] ?? 20), 2, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'status' => 'active',
        ]);

        return response()->json(['data' => $asset], 201);
    }

    public function postDepreciation(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        $result = $this->tx->run(function () use ($ctx, $id): array {
            $asset = AssetModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $remaining = bcsub((string) $asset->acquisition_cost, (string) $asset->accumulated_depreciation, 4);
            $annual = bcmul((string) $asset->acquisition_cost, bcdiv((string) $asset->annual_depreciation_rate, '100', 6), 4);
            $monthly = bcdiv($annual, '12', 4);
            $charge = bccomp($monthly, $remaining, 4) > 0 ? $remaining : $monthly;

            if (bccomp($charge, '0', 4) > 0) {
                $asset->update([
                    'accumulated_depreciation' => bcadd((string) $asset->accumulated_depreciation, $charge, 4),
                ]);

                $this->outbox->record(new DomainEvent(
                    eventId: (string) Str::uuid(),
                    tenantId: $ctx->tenantId,
                    companyId: $ctx->companyId,
                    type: 'assets.depreciation.posted.v1',
                    schemaVersion: 'v1',
                    payload: [
                        'asset_id' => $asset->id,
                        'asset_tag' => $asset->asset_tag,
                        'asset_name' => $asset->name,
                        'depreciation_amount' => $charge,
                        'currency' => $asset->currency,
                        'actor_user_id' => $ctx->userId,
                    ],
                    occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                    correlationId: $ctx->correlationId,
                ));

                $this->audit->record(
                    tenantId: $ctx->tenantId,
                    companyId: $ctx->companyId,
                    actorUserId: $ctx->userId,
                    action: 'assets.depreciation.post',
                    outcome: 'allowed',
                    capability: 'assets.depreciation.post',
                    resourceType: 'ast_asset',
                    resourceId: (string) $asset->id,
                    correlationId: $ctx->correlationId,
                    metadata: ['charge' => $charge],
                );
            }

            return ['asset' => $asset->refresh(), 'depreciation_charge' => $charge];
        });

        return response()->json(['data' => $result]);
    }

    public function compliance(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = ComplianceObligationModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeCompliance(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'framework' => ['sometimes', 'string', 'max:80'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'risk_level' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
        ]);

        $item = ComplianceObligationModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'title' => $validated['title'],
            'framework' => $validated['framework'] ?? 'ISO27001',
            'due_date' => $validated['due_date'] ?? null,
            'risk_level' => $validated['risk_level'] ?? 'medium',
            'status' => 'open',
        ]);

        return response()->json(['data' => $item], 201);
    }

    public function updateAssetStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['active', 'maintenance', 'retired'])]]);
        $asset = AssetModel::query()
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->firstOrFail();
        $asset->update(['status' => $v['status']]);

        return response()->json(['data' => $asset->refresh()]);
    }

    public function completeCompliance(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $item = ComplianceObligationModel::query()
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->firstOrFail();
        $item->update(['status' => 'compliant']);

        return response()->json(['data' => $item->refresh()]);
    }

    public function workflowRules(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = WorkflowRuleModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeWorkflowRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'domain' => ['required', Rule::in(['accounting', 'hrms', 'procurement', 'assets'])],
            'name' => ['required', 'string', 'max:140'],
            'threshold_amount' => ['required', 'numeric', 'min:0'],
            'approver_role_slug' => ['sometimes', 'string', 'max:80'],
        ]);

        $rule = WorkflowRuleModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'domain' => $validated['domain'],
            'name' => $validated['name'],
            'threshold_amount' => number_format((float) $validated['threshold_amount'], 4, '.', ''),
            'approver_role_slug' => $validated['approver_role_slug'] ?? 'tenant_owner',
            'is_active' => true,
        ]);

        return response()->json(['data' => $rule], 201);
    }

    /**
     * Tenant-scoped Executive BI Summary (aggregate metrics only, zero N+1).
     */
    public function biSummary(): JsonResponse
    {
        $ctx = $this->holder->get();

        $assetBookValue = (string) (DB::table('ast_assets')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->selectRaw('COALESCE(SUM(acquisition_cost - accumulated_depreciation), 0) as net_book')
            ->value('net_book') ?? '0');

        return response()->json([
            'data' => [
                'active_apps_count' => DB::table('tenant_applications')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('status', 'active')
                    ->count(),
                'assets_count' => DB::table('ast_assets')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->count(),
                'assets_net_book_value' => number_format((float) $assetBookValue, 2, '.', ''),
                'open_compliance_items' => DB::table('ast_compliance_obligations')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->where('status', 'open')
                    ->count(),
                'active_workflow_rules' => DB::table('wf_approval_rules')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->where('is_active', true)
                    ->count(),
                'audit_events_count' => DB::table('audit_events')
                    ->where('tenant_id', $ctx->tenantId)
                    ->count(),
                'outbox_events_published' => DB::table('outbox_events')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('status', 'published')
                    ->count(),
            ],
        ]);
    }
}
