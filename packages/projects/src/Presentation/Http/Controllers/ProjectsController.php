<?php

declare(strict_types=1);

namespace Nubicus\Projects\Presentation\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Nubicus\Projects\Infrastructure\Persistence\Models\ProjectModel;
use Nubicus\Projects\Infrastructure\Persistence\Models\TicketModel;
use Nubicus\Projects\Infrastructure\Persistence\Models\TimesheetModel;

final class ProjectsController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function projects(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = ProjectModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeProject(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:48',
                Rule::unique('prj_projects', 'code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'budget' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $project = ProjectModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'client_name' => $validated['client_name'] ?? null,
            'budget' => number_format((float) $validated['budget'], 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'status' => 'active',
        ]);

        return response()->json(['data' => $project], 201);
    }

    public function timesheets(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $rows = TimesheetModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'tenant_id', 'company_id', 'project_id', 'work_date', 'hours', 'hourly_rate', 'billable_amount', 'currency', 'description', 'status', 'approved_at'])
            ->with([
                'project' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'code', 'name']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($rows);
    }

    public function storeTimesheet(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'project_id' => ['required', 'integer'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'hours' => ['required', 'numeric', 'gt:0', 'max:24'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string', 'max:255'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $projectExists = ProjectModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['project_id'])
            ->exists();

        if (! $projectExists) {
            return response()->json(['error' => 'invalid_project', 'message' => 'Project not found in active scope.'], 422);
        }

        $hours = number_format((float) $validated['hours'], 2, '.', '');
        $rate = number_format((float) $validated['hourly_rate'], 4, '.', '');
        $amount = bcmul($hours, $rate, 4);

        $ts = TimesheetModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'project_id' => (int) $validated['project_id'],
            'work_date' => $validated['work_date'],
            'hours' => $hours,
            'hourly_rate' => $rate,
            'billable_amount' => $amount,
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'description' => $validated['description'],
            'status' => 'submitted',
        ]);

        return response()->json(['data' => $ts], 201);
    }

    public function approveTimesheet(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        $ts = $this->tx->run(function () use ($ctx, $id): TimesheetModel {
            $ts = TimesheetModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ts->status === 'approved') {
                return $ts;
            }

            $ts->update([
                'status' => 'approved',
                'approved_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $ctx->tenantId,
                companyId: $ctx->companyId,
                type: 'projects.timesheet.approved.v1',
                schemaVersion: 'v1',
                payload: [
                    'timesheet_id' => $ts->id,
                    'project_id' => $ts->project_id,
                    'billable_amount' => (string) $ts->billable_amount,
                    'currency' => $ts->currency,
                    'description' => $ts->description,
                    'actor_user_id' => $ctx->userId,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $ctx->correlationId,
            ));

            $this->audit->record(
                tenantId: $ctx->tenantId,
                companyId: $ctx->companyId,
                actorUserId: $ctx->userId,
                action: 'projects.timesheet.approve',
                outcome: 'allowed',
                capability: 'projects.timesheet.approve',
                resourceType: 'prj_timesheet',
                resourceId: (string) $ts->id,
                correlationId: $ctx->correlationId,
            );

            return $ts->refresh();
        });

        return response()->json(['data' => $ts]);
    }

    public function tickets(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = TicketModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeTicket(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'sla_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
        ]);

        $count = TicketModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->count();

        $ticket = TicketModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'ticket_number' => sprintf('TKT-%06d', $count + 1),
            'subject' => $validated['subject'],
            'priority' => $validated['priority'] ?? 'medium',
            'sla_hours' => (int) ($validated['sla_hours'] ?? 24),
            'status' => 'open',
        ]);

        return response()->json(['data' => $ticket], 201);
    }

    public function resolveTicket(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $ticket = TicketModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->firstOrFail();

        $ticket->update([
            'status' => 'resolved',
            'resolved_at' => Carbon::now('UTC'),
        ]);

        return response()->json(['data' => $ticket->refresh()]);
    }

    public function updateProjectStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['active', 'on_hold', 'completed'])]]);
        $project = ProjectModel::query()
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->firstOrFail();
        $project->update(['status' => $v['status']]);

        return response()->json(['data' => $project->refresh()]);
    }

    public function profitability(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = \Illuminate\Support\Facades\DB::table('prj_projects as p')
            ->leftJoin('prj_timesheets as t', function ($join) use ($ctx): void {
                $join->on('t.project_id', '=', 'p.id')
                    ->where('t.tenant_id', '=', $ctx->tenantId)
                    ->where('t.company_id', '=', $ctx->companyId)
                    ->where('t.status', '=', 'approved');
            })
            ->where('p.tenant_id', $ctx->tenantId)
            ->where('p.company_id', $ctx->companyId)
            ->groupBy('p.id', 'p.code', 'p.name', 'p.budget', 'p.status')
            ->select([
                'p.id', 'p.code', 'p.name', 'p.budget', 'p.status',
                \Illuminate\Support\Facades\DB::raw('COALESCE(SUM(t.billable_amount), 0) as billed_total'),
            ])
            ->get();

        return response()->json(['data' => $rows]);
    }
}
