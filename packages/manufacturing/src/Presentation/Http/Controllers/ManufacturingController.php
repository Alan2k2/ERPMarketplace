<?php

declare(strict_types=1);

namespace Nubicus\Manufacturing\Presentation\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Nubicus\Manufacturing\Infrastructure\Persistence\Models\BomModel;
use Nubicus\Manufacturing\Infrastructure\Persistence\Models\QcInspectionModel;
use Nubicus\Manufacturing\Infrastructure\Persistence\Models\WorkOrderModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ManufacturingController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function boms(): JsonResponse
    {
        $ctx = $this->holder->get();
        $boms = BomModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $boms]);
    }

    public function storeBom(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'bom_code' => [
                'required', 'string', 'max:48',
                Rule::unique('mfg_boms', 'bom_code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'product_name' => ['required', 'string', 'max:160'],
            'revision' => ['sometimes', 'string', 'max:16'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'components' => ['sometimes', 'array'],
        ]);

        $bom = BomModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'bom_code' => strtoupper($validated['bom_code']),
            'product_name' => $validated['product_name'],
            'revision' => $validated['revision'] ?? 'R1',
            'standard_cost' => number_format((float) $validated['standard_cost'], 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'components_json' => $validated['components'] ?? [],
            'status' => 'active',
        ]);

        return response()->json(['data' => $bom], 201);
    }

    public function workOrders(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $orders = WorkOrderModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'tenant_id', 'company_id', 'bom_id', 'wo_number', 'planned_qty', 'produced_qty', 'scrap_qty', 'status', 'completed_at'])
            ->with([
                'bom' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'bom_code', 'product_name', 'standard_cost', 'currency']),
            ])
            ->withCount([
                'inspections' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($orders);
    }

    public function storeWorkOrder(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'bom_id' => ['required', 'integer'],
            'planned_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $bomExists = BomModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['bom_id'])
            ->exists();

        if (! $bomExists) {
            return response()->json(['error' => 'invalid_bom', 'message' => 'BOM not found in active scope.'], 422);
        }

        $count = WorkOrderModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->count();

        $wo = WorkOrderModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'bom_id' => (int) $validated['bom_id'],
            'wo_number' => sprintf('WO-%06d', $count + 1),
            'planned_qty' => number_format((float) $validated['planned_qty'], 4, '.', ''),
            'produced_qty' => '0.0000',
            'scrap_qty' => '0.0000',
            'status' => 'in_progress',
        ]);

        return response()->json(['data' => $wo], 201);
    }

    public function completeWorkOrder(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'produced_qty' => ['required', 'numeric', 'gt:0'],
            'scrap_qty' => ['sometimes', 'numeric', 'min:0'],
            'qc_result' => ['sometimes', Rule::in(['passed', 'failed', 'rework'])],
        ]);

        $wo = $this->tx->run(function () use ($ctx, $id, $validated): WorkOrderModel {
            $wo = WorkOrderModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $wo->update([
                'produced_qty' => number_format((float) $validated['produced_qty'], 4, '.', ''),
                'scrap_qty' => number_format((float) ($validated['scrap_qty'] ?? 0), 4, '.', ''),
                'status' => 'completed',
                'completed_at' => Carbon::now('UTC'),
            ]);

            QcInspectionModel::query()->create([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'work_order_id' => $wo->id,
                'result' => $validated['qc_result'] ?? 'passed',
                'defects_found' => (int) ($validated['scrap_qty'] ?? 0),
                'inspector_user_id' => $ctx->userId,
                'inspected_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $ctx->tenantId,
                companyId: $ctx->companyId,
                type: 'manufacturing.work_order.completed.v1',
                schemaVersion: 'v1',
                payload: [
                    'work_order_id' => $wo->id,
                    'wo_number' => $wo->wo_number,
                    'produced_qty' => (string) $wo->produced_qty,
                    'scrap_qty' => (string) $wo->scrap_qty,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $ctx->correlationId,
            ));

            $this->audit->record(
                tenantId: $ctx->tenantId,
                companyId: $ctx->companyId,
                actorUserId: $ctx->userId,
                action: 'manufacturing.wo.complete',
                outcome: 'allowed',
                capability: 'manufacturing.work_order.manage',
                resourceType: 'mfg_work_order',
                resourceId: (string) $wo->id,
                correlationId: $ctx->correlationId,
            );

            return $wo->refresh();
        });

        return response()->json(['data' => $wo]);
    }

    public function mrpSummary(): JsonResponse
    {
        $ctx = $this->holder->get();
        $orders = WorkOrderModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['planned_qty', 'produced_qty', 'scrap_qty', 'status'])
            ->get();

        $planned = $orders->sum(fn ($o) => (float) $o->planned_qty);
        $produced = $orders->sum(fn ($o) => (float) $o->produced_qty);
        $scrap = $orders->sum(fn ($o) => (float) $o->scrap_qty);

        return response()->json([
            'data' => [
                'total_work_orders' => $orders->count(),
                'completed_work_orders' => $orders->where('status', 'completed')->count(),
                'total_planned_qty' => $planned,
                'total_produced_qty' => $produced,
                'total_scrap_qty' => $scrap,
                'yield_percent' => ($produced + $scrap) > 0 ? round(($produced / ($produced + $scrap)) * 100, 2) : 100.0,
            ],
        ]);
    }
}
