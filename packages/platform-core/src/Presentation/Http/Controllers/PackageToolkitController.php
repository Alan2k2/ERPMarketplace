<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

/**
 * Universal Package Productivity Toolkit (Tasks, Notes, Approvals, KPI Goals,
 * Custom Fields, Schedules, Budgets, SLAs, Documents, Webhooks & Health Score)
 * available across ALL 40 first-party Boltoni ERP packages.
 */
final class PackageToolkitController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function index(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $tasks = DB::table('package_tasks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $notes = DB::table('package_notes')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $approvals = Schema::hasTable('package_approvals')
            ? DB::table('package_approvals')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->get()
            : collect();

        $goals = Schema::hasTable('package_goals')
            ? DB::table('package_goals')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $recentAudit = Schema::hasTable('audit_events')
            ? DB::table('audit_events')
                ->where('tenant_id', $ctx->tenantId)
                ->where(function ($q) use ($slug): void {
                    $q->where('action', 'like', '%'.$slug.'%')
                        ->orWhere('resource_type', 'like', '%'.$slug.'%');
                })
                ->orderByDesc('id')
                ->limit(15)
                ->get(['id', 'action', 'outcome', 'resource_type', 'resource_id', 'occurred_at'])
            : collect();

        $customFields = Schema::hasTable('package_custom_fields')
            ? DB::table('package_custom_fields')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $schedules = Schema::hasTable('package_schedules')
            ? DB::table('package_schedules')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $budgets = Schema::hasTable('package_budgets')
            ? DB::table('package_budgets')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $slas = Schema::hasTable('package_slas')
            ? DB::table('package_slas')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByRaw("CASE WHEN status = 'escalated' THEN 0 WHEN status = 'open' THEN 1 WHEN status = 'investigating' THEN 2 ELSE 3 END")
                ->orderByDesc('id')
                ->get()
            : collect();

        $documents = Schema::hasTable('package_documents')
            ? DB::table('package_documents')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $webhooks = Schema::hasTable('package_webhooks')
            ? DB::table('package_webhooks')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $rules = Schema::hasTable('package_rules')
            ? DB::table('package_rules')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
            : collect();

        $comments = Schema::hasTable('package_comments')
            ? DB::table('package_comments')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('is_pinned')
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        $checklists = Schema::hasTable('package_checklists')
            ? DB::table('package_checklists')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('app_slug', $slug)
                ->orderByDesc('id')
                ->get()
                ->map(function ($row) {
                    $row->items = json_decode((string) $row->items_json, true) ?: [];
                    return $row;
                })
            : collect();

        $openTasks = $tasks->where('status', 'open')->count();
        $pendingApprovals = $approvals->where('status', 'pending')->count();
        $overBudgetCount = $budgets->where('status', 'over_budget')->count();
        $openSlasCount = $slas->whereIn('status', ['open', 'investigating', 'escalated'])->count();
        $escalatedSlasCount = $slas->where('status', 'escalated')->count();

        $healthScore = max(0, min(100, 100 - ($escalatedSlasCount * 15) - ($overBudgetCount * 12) - ($pendingApprovals * 4) - ($openTasks * 2)));

        $grade = $healthScore >= 95 ? 'A+' : ($healthScore >= 85 ? 'A' : ($healthScore >= 70 ? 'B' : ($healthScore >= 55 ? 'C' : 'At Risk')));
        $insights = [];
        if ($escalatedSlasCount > 0) {
            $insights[] = ['severity' => 'critical', 'text' => "{$escalatedSlasCount} escalated SLA blocker(s) require immediate executive intervention.", 'suggested_task' => "Resolve escalated {$slug} SLA blocker"];
        }
        if ($overBudgetCount > 0) {
            $insights[] = ['severity' => 'warning', 'text' => "{$overBudgetCount} cost-center budget(s) exceeded allocated cap — review spend controls.", 'suggested_task' => "Audit {$slug} over-budget spend variance"];
        }
        if ($pendingApprovals > 0) {
            $insights[] = ['severity' => 'info', 'text' => "{$pendingApprovals} pending approval(s) waiting for sign-off in {$slug}.", 'suggested_task' => "Clear pending {$slug} approval queue"];
        }
        if ($rules->where('is_active', true)->count() === 0) {
            $insights[] = ['severity' => 'tip', 'text' => "No active automation rules yet — add an IF/THEN rule to eliminate manual follow-ups.", 'suggested_task' => "Configure first automation rule for {$slug}"];
        }
        if ($insights === []) {
            $insights[] = ['severity' => 'success', 'text' => "All operational indicators in {$slug} are green with zero blockers or budget overruns.", 'suggested_task' => null];
        }

        return response()->json([
            'app_slug' => $slug,
            'tasks' => $tasks,
            'notes' => $notes,
            'approvals' => $approvals,
            'goals' => $goals,
            'custom_fields' => $customFields,
            'schedules' => $schedules,
            'budgets' => $budgets,
            'slas' => $slas,
            'documents' => $documents,
            'webhooks' => $webhooks,
            'rules' => $rules,
            'comments' => $comments,
            'checklists' => $checklists,
            'recent_audit' => $recentAudit,
            'open_tasks_count' => $openTasks,
            'pending_approvals_count' => $pendingApprovals,
            'over_budget_count' => $overBudgetCount,
            'open_slas_count' => $openSlasCount,
            'health_score' => $healthScore,
            'ai_brief' => [
                'grade' => $grade,
                'summary' => sprintf('%s Readiness %s (%d/100) — %d open tasks, %d active rules, %d checklists.', strtoupper($slug), $grade, $healthScore, $openTasks, $rules->where('is_active', true)->count(), $checklists->count()),
                'insights' => $insights,
            ],
        ]);
    }

    public function storeTask(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
        ]);

        $id = DB::table('package_tasks')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'title' => $v['title'],
            'priority' => $v['priority'] ?? 'medium',
            'assigned_to' => $v['assigned_to'] ?? null,
            'due_date' => $v['due_date'] ?? null,
            'status' => 'open',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_tasks')->find($id)], 201);
    }

    public function toggleTask(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $task = DB::table('package_tasks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $task) {
            return response()->json(['message' => 'Task not found.'], 404);
        }

        $next = $task->status === 'open' ? 'done' : 'open';
        DB::table('package_tasks')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('package_tasks')->find($id)]);
    }

    public function deleteTask(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_tasks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function storeNote(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $id = DB::table('package_notes')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'author' => $request->user()?->name ?? 'Workspace Member',
            'body' => $v['body'],
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_notes')->find($id)], 201);
    }

    public function deleteNote(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_notes')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function storeApproval(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $id = DB::table('package_approvals')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'title' => $v['title'],
            'requested_by' => $request->user()?->name ?? 'Workspace Member',
            'amount' => number_format((float) ($v['amount'] ?? 0), 4, '.', ''),
            'status' => 'pending',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_approvals')->find($id)], 201);
    }

    public function decideApproval(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $updated = DB::table('package_approvals')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->update([
                'status' => $v['status'],
                'decided_by' => $request->user()?->name ?? 'Approver',
                'decided_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Approval request not found.'], 404);
        }

        return response()->json(['data' => DB::table('package_approvals')->find($id)]);
    }

    public function storeGoal(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'metric_name' => ['required', 'string', 'max:160'],
            'target_value' => ['required', 'numeric', 'min:0.01'],
            'current_value' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:24'],
        ]);

        $id = DB::table('package_goals')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'metric_name' => $v['metric_name'],
            'target_value' => number_format((float) $v['target_value'], 4, '.', ''),
            'current_value' => number_format((float) ($v['current_value'] ?? 0), 4, '.', ''),
            'unit' => $v['unit'] ?? '%',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_goals')->find($id)], 201);
    }

    public function updateGoalProgress(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'current_value' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = DB::table('package_goals')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->update([
                'current_value' => number_format((float) $v['current_value'], 4, '.', ''),
                'updated_at' => now('UTC'),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'KPI goal not found.'], 404);
        }

        return response()->json(['data' => DB::table('package_goals')->find($id)]);
    }

    public function deleteGoal(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_goals')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function storeCustomField(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'field_name' => ['required', 'string', 'max:120'],
            'field_type' => ['sometimes', Rule::in(['text', 'number', 'date', 'boolean'])],
            'field_value' => ['nullable', 'string', 'max:500'],
            'is_required' => ['sometimes', 'boolean'],
        ]);

        $id = DB::table('package_custom_fields')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'field_name' => $v['field_name'],
            'field_type' => $v['field_type'] ?? 'text',
            'field_value' => $v['field_value'] ?? '',
            'is_required' => (bool) ($v['is_required'] ?? false),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_custom_fields')->find($id)], 201);
    }

    public function deleteCustomField(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_custom_fields')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function storeSchedule(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'job_name' => ['required', 'string', 'max:160'],
            'frequency' => ['sometimes', Rule::in(['daily', 'weekly', 'monthly'])],
            'action_summary' => ['required', 'string', 'max:240'],
        ]);

        $id = DB::table('package_schedules')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'job_name' => $v['job_name'],
            'frequency' => $v['frequency'] ?? 'daily',
            'action_summary' => $v['action_summary'],
            'is_active' => true,
            'run_count' => 0,
            'last_run_at' => null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_schedules')->find($id)], 201);
    }

    public function runSchedule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $job = DB::table('package_schedules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $job) {
            return response()->json(['message' => 'Scheduled job not found.'], 404);
        }

        DB::table('package_schedules')->where('id', $id)->update([
            'run_count' => ((int) $job->run_count) + 1,
            'last_run_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_schedules')->find($id)]);
    }

    public function toggleSchedule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $job = DB::table('package_schedules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $job) {
            return response()->json(['message' => 'Scheduled job not found.'], 404);
        }

        DB::table('package_schedules')->where('id', $id)->update([
            'is_active' => ! ((bool) $job->is_active),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_schedules')->find($id)]);
    }

    public function deleteSchedule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_schedules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Package Budgets & Spend Control ─────────────────────────────
    public function storeBudget(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'cost_center' => ['required', 'string', 'max:140'],
            'fiscal_period' => ['nullable', 'string', 'max:40'],
            'allocated_amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $id = DB::table('package_budgets')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'cost_center' => trim($v['cost_center']),
            'fiscal_period' => $v['fiscal_period'] ?? 'FY2026',
            'allocated_amount' => number_format((float) $v['allocated_amount'], 4, '.', ''),
            'spent_amount' => '0.0000',
            'status' => 'on_track',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_budgets')->find($id)], 201);
    }

    public function logBudgetSpend(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'add_spend' => ['required', 'numeric', 'min:0.01'],
        ]);

        $budget = DB::table('package_budgets')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $budget) {
            return response()->json(['message' => 'Budget line not found.'], 404);
        }

        $newSpent = ((float) $budget->spent_amount) + ((float) $v['add_spend']);
        $alloc = (float) $budget->allocated_amount;
        $pct = $alloc > 0 ? ($newSpent / $alloc) * 100 : 100;
        $status = $pct > 100 ? 'over_budget' : ($pct >= 80 ? 'warning' : 'on_track');

        DB::table('package_budgets')->where('id', $id)->update([
            'spent_amount' => number_format($newSpent, 4, '.', ''),
            'status' => $status,
            'updated_at' => now('UTC'),
        ]);

        if ($status === 'over_budget' && Schema::hasTable('workspace_notifications')) {
            DB::table('workspace_notifications')->insert([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'category' => 'Budget Alert',
                'severity' => 'warning',
                'title' => strtoupper($slug).' Budget Exceeded: '.$budget->cost_center,
                'message' => sprintf('Spend ($%.2f) exceeded allocated budget ($%.2f).', $newSpent, $alloc),
                'app_slug' => $slug,
                'is_read' => false,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
        }

        return response()->json(['data' => DB::table('package_budgets')->find($id)]);
    }

    public function deleteBudget(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_budgets')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Package SLA & Issue Escalation Tracker ──────────────────────
    public function storeSla(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'severity' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'target_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'owner' => ['nullable', 'string', 'max:120'],
        ]);

        $id = DB::table('package_slas')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'title' => trim($v['title']),
            'severity' => $v['severity'] ?? 'medium',
            'target_hours' => (int) ($v['target_hours'] ?? 24),
            'owner' => $v['owner'] ?? ($request->user()?->name ?? 'Operations Lead'),
            'status' => 'open',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_slas')->find($id)], 201);
    }

    public function updateSlaStatus(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'status' => ['required', Rule::in(['open', 'investigating', 'escalated', 'resolved'])],
        ]);

        $sla = DB::table('package_slas')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $sla) {
            return response()->json(['message' => 'SLA issue not found.'], 404);
        }

        DB::table('package_slas')->where('id', $id)->update([
            'status' => $v['status'],
            'resolved_at' => $v['status'] === 'resolved' ? now('UTC') : null,
            'updated_at' => now('UTC'),
        ]);

        if ($v['status'] === 'escalated' && Schema::hasTable('workspace_notifications')) {
            DB::table('workspace_notifications')->insert([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'category' => 'SLA Escalation',
                'severity' => 'critical',
                'title' => strtoupper($slug).' SLA Escalated: '.$sla->title,
                'message' => 'Immediate attention required — target SLA '.$sla->target_hours.'h.',
                'app_slug' => $slug,
                'is_read' => false,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
        }

        return response()->json(['data' => DB::table('package_slas')->find($id)]);
    }

    public function deleteSla(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_slas')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Package Document & Policy Vault ─────────────────────────────
    public function storeDocument(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'doc_type' => ['sometimes', Rule::in(['sop', 'policy', 'contract', 'certificate', 'report'])],
            'reference_url' => ['nullable', 'string', 'max:300'],
            'owner' => ['nullable', 'string', 'max:120'],
        ]);

        $id = DB::table('package_documents')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'title' => trim($v['title']),
            'doc_type' => $v['doc_type'] ?? 'sop',
            'version' => '1.0',
            'reference_url' => $v['reference_url'] ?? null,
            'owner' => $v['owner'] ?? ($request->user()?->name ?? 'Workspace Member'),
            'status' => 'active',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_documents')->find($id)], 201);
    }

    public function bumpDocumentVersion(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $doc = DB::table('package_documents')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $doc) {
            return response()->json(['message' => 'Document not found.'], 404);
        }

        $nextVersion = number_format(((float) $doc->version) + 0.1, 1, '.', '');
        DB::table('package_documents')->where('id', $id)->update([
            'version' => $nextVersion,
            'status' => 'active',
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_documents')->find($id)]);
    }

    public function deleteDocument(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_documents')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Package Outbound Event Webhooks ─────────────────────────────
    public function storeWebhook(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'event_trigger' => ['nullable', 'string', 'max:120'],
            'target_url' => ['required', 'string', 'max:300'],
        ]);

        $id = DB::table('package_webhooks')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'name' => trim($v['name']),
            'event_trigger' => $v['event_trigger'] ?? ($slug.'.record.updated'),
            'target_url' => trim($v['target_url']),
            'is_active' => true,
            'delivery_count' => 0,
            'last_fired_at' => null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_webhooks')->find($id)], 201);
    }

    public function testFireWebhook(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $hook = DB::table('package_webhooks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $hook) {
            return response()->json(['message' => 'Webhook not found.'], 404);
        }

        DB::table('package_webhooks')->where('id', $id)->update([
            'delivery_count' => ((int) $hook->delivery_count) + 1,
            'last_fired_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_webhooks')->find($id)]);
    }

    public function toggleWebhook(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $hook = DB::table('package_webhooks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $hook) {
            return response()->json(['message' => 'Webhook not found.'], 404);
        }

        DB::table('package_webhooks')->where('id', $id)->update([
            'is_active' => ! ((bool) $hook->is_active),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_webhooks')->find($id)]);
    }

    public function deleteWebhook(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_webhooks')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── No-Code IF/THEN Automation Rules Engine ─────────────────────
    public function storeRule(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'rule_name' => ['required', 'string', 'max:160'],
            'trigger_event' => ['required', 'string', 'max:120'],
            'condition_expr' => ['nullable', 'string', 'max:200'],
            'action_type' => ['sometimes', Rule::in(['notify_bell', 'create_task', 'fire_webhook', 'flag_audit'])],
        ]);

        $id = DB::table('package_rules')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'rule_name' => trim($v['rule_name']),
            'trigger_event' => trim($v['trigger_event']),
            'condition_expr' => $v['condition_expr'] ?? 'always',
            'action_type' => $v['action_type'] ?? 'notify_bell',
            'is_active' => true,
            'trigger_count' => 0,
            'last_triggered_at' => null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_rules')->find($id)], 201);
    }

    public function simulateRule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $rule = DB::table('package_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $rule) {
            return response()->json(['message' => 'Automation rule not found.'], 404);
        }

        $now = now('UTC');
        DB::table('package_rules')->where('id', $id)->update([
            'trigger_count' => ((int) $rule->trigger_count) + 1,
            'last_triggered_at' => $now,
            'updated_at' => $now,
        ]);

        if ($rule->action_type === 'create_task') {
            DB::table('package_tasks')->insert([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'app_slug' => $slug,
                'title' => '[Auto Rule] '.$rule->rule_name,
                'priority' => 'high',
                'assigned_to' => 'Automation Bot',
                'status' => 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } elseif ($rule->action_type === 'notify_bell' && Schema::hasTable('workspace_notifications')) {
            DB::table('workspace_notifications')->insert([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'category' => 'Automation Rule',
                'severity' => 'info',
                'title' => strtoupper($slug).' Rule Fired: '.$rule->rule_name,
                'message' => 'Triggered on '.$rule->trigger_event.' (condition: '.($rule->condition_expr ?: 'always').').',
                'app_slug' => $slug,
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json(['data' => DB::table('package_rules')->find($id)]);
    }

    public function toggleRule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $rule = DB::table('package_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $rule) {
            return response()->json(['message' => 'Automation rule not found.'], 404);
        }

        DB::table('package_rules')->where('id', $id)->update([
            'is_active' => ! ((bool) $rule->is_active),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_rules')->find($id)]);
    }

    public function deleteRule(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Team Collaboration & @Mention Feed ──────────────────────────
    public function storeComment(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'tag' => ['sometimes', Rule::in(['update', 'decision', 'blocker', 'handoff'])],
        ]);

        $id = DB::table('package_comments')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'author' => $request->user()?->name ?? 'Workspace Member',
            'tag' => $v['tag'] ?? 'update',
            'message' => trim($v['message']),
            'is_pinned' => false,
            'likes_count' => 0,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('package_comments')->find($id)], 201);
    }

    public function interactComment(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['action' => ['required', Rule::in(['pin', 'like'])]]);

        $comment = DB::table('package_comments')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $comment) {
            return response()->json(['message' => 'Comment not found.'], 404);
        }

        if ($v['action'] === 'pin') {
            DB::table('package_comments')->where('id', $id)->update([
                'is_pinned' => ! ((bool) $comment->is_pinned),
                'updated_at' => now('UTC'),
            ]);
        } else {
            DB::table('package_comments')->where('id', $id)->update([
                'likes_count' => ((int) $comment->likes_count) + 1,
                'updated_at' => now('UTC'),
            ]);
        }

        return response()->json(['data' => DB::table('package_comments')->find($id)]);
    }

    public function deleteComment(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_comments')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Reusable SOP Checklists & Runbooks ──────────────────────────
    public function storeChecklist(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['sometimes', Rule::in(['onboarding', 'month_end', 'audit', 'release', 'daily_ops'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'string', 'max:200'],
        ]);

        $items = array_values(array_map(fn (string $label) => ['label' => trim($label), 'done' => false], $v['items']));
        $id = DB::table('package_checklists')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'app_slug' => $slug,
            'title' => trim($v['title']),
            'category' => $v['category'] ?? 'daily_ops',
            'items_json' => json_encode($items),
            'completion_pct' => 0,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $row = DB::table('package_checklists')->find($id);
        $row->items = $items;

        return response()->json(['data' => $row], 201);
    }

    public function toggleChecklistItem(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['index' => ['required', 'integer', 'min:0']]);

        $cl = DB::table('package_checklists')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->first();

        if (! $cl) {
            return response()->json(['message' => 'Checklist not found.'], 404);
        }

        $items = json_decode((string) $cl->items_json, true) ?: [];
        $idx = (int) $v['index'];
        if (! isset($items[$idx])) {
            return response()->json(['message' => 'Checklist item index out of bounds.'], 422);
        }

        $items[$idx]['done'] = ! ((bool) $items[$idx]['done']);
        $doneCount = count(array_filter($items, fn (array $it) => (bool) ($it['done'] ?? false)));
        $pct = count($items) > 0 ? (int) round(($doneCount / count($items)) * 100) : 0;

        DB::table('package_checklists')->where('id', $id)->update([
            'items_json' => json_encode($items),
            'completion_pct' => $pct,
            'updated_at' => now('UTC'),
        ]);

        $row = DB::table('package_checklists')->find($id);
        $row->items = $items;

        return response()->json(['data' => $row]);
    }

    public function deleteChecklist(string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('package_checklists')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('app_slug', $slug)
            ->where('id', $id)
            ->delete();

        return response()->json(['deleted' => true]);
    }
}
