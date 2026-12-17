<?php

declare(strict_types=1);

namespace Nubicus\Automation\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class AutomationController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'webhooks' => DB::table('auto_webhooks')->where('tenant_id', $ctx->tenantId)->orderByDesc('id')->get(),
            'rules' => DB::table('auto_rules')->where('tenant_id', $ctx->tenantId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeWebhook(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_url' => ['required', 'url', 'max:255'],
            'event_type' => ['required', 'string', 'max:120'],
        ]);

        // SRA.pdf Page 20 SSRF control: block localhost/internal targets
        $host = strtolower((string) parse_url($v['target_url'], PHP_URL_HOST));
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '169.254.169.254'], true)) {
            return response()->json(['error' => 'ssrf_blocked', 'message' => 'Internal or link-local webhook targets are blocked.'], 422);
        }

        $secret = 'whsec_'.Str::random(24);
        $id = DB::table('auto_webhooks')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'name' => $v['name'],
            'target_url' => $v['target_url'], 'event_type' => $v['event_type'],
            'signing_secret_preview' => substr($secret, 0, 12).'••••',
            'is_active' => true, 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('auto_webhooks')->find($id)], 201);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'trigger_event' => ['required', 'string', 'max:120'],
            'action_description' => ['required', 'string', 'max:200'],
        ]);

        $id = DB::table('auto_rules')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'name' => $v['name'],
            'trigger_event' => $v['trigger_event'], 'action_description' => $v['action_description'],
            'is_active' => true, 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('auto_rules')->find($id)], 201);
    }

    public function toggleRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $rule = DB::table('auto_rules')->where('tenant_id', $ctx->tenantId)->where('id', $id)->first();
        if ($rule === null) {
            return response()->json(['error' => 'not_found'], 404);
        }
        $next = ! (bool) $rule->is_active;
        DB::table('auto_rules')->where('id', $id)->update(['is_active' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['id' => $id, 'is_active' => $next]);
    }

    /**
     * SRA.pdf Page 36: AI Assistant uses authorized tenant-scoped data only and cites business records.
     */
    public function aiQuery(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['prompt' => ['required', 'string', 'max:400']]);
        $q = strtolower($v['prompt']);
        $t = $ctx->tenantId;
        $c = $ctx->companyId;

        $facts = [];
        if (str_contains($q, 'revenue') || str_contains($q, 'finance') || str_contains($q, 'invoice') || str_contains($q, 'summary')) {
            $rev = Schema::hasTable('acc_lines') ? (float) DB::table('acc_lines as l')->join('acc_accounts as a', 'a.id', '=', 'l.account_id')->where('l.tenant_id', $t)->where('l.company_id', $c)->where('a.type', 'revenue')->selectRaw('COALESCE(SUM(l.credit - l.debit), 0) as v')->value('v') : 0;
            $journals = Schema::hasTable('acc_journals') ? DB::table('acc_journals')->where('tenant_id', $t)->where('company_id', $c)->count() : 0;
            $facts[] = "Ledger Revenue: \${$rev} across {$journals} posted journal(s) [Source: acc_journals/acc_lines].";
        }
        if (str_contains($q, 'deal') || str_contains($q, 'crm') || str_contains($q, 'sales') || str_contains($q, 'summary')) {
            $deals = Schema::hasTable('crm_deals') ? DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->count() : 0;
            $pipe = Schema::hasTable('crm_deals') ? (float) DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->sum('amount') : 0;
            $facts[] = "CRM Pipeline: {$deals} deal(s) totaling \${$pipe} [Source: crm_deals].";
        }
        if (str_contains($q, 'employee') || str_contains($q, 'hr') || str_contains($q, 'staff') || str_contains($q, 'summary')) {
            $emps = Schema::hasTable('hr_employees') ? DB::table('hr_employees')->where('tenant_id', $t)->where('company_id', $c)->count() : 0;
            $facts[] = "Active Workforce: {$emps} employee(s) [Source: hr_employees].";
        }
        if ($facts === []) {
            $apps = DB::table('tenant_applications')->where('tenant_id', $t)->where('status', 'active')->count();
            $audit = DB::table('audit_events')->where('tenant_id', $t)->count();
            $facts[] = "Workspace Status: {$apps} active application(s) and {$audit} audited security events. Try asking about 'revenue', 'deals', 'employees', or 'summary'.";
        }

        return response()->json([
            'answer' => implode(' ', $facts),
            'citations' => $facts,
            'guardrail' => 'Read-only authorized tenant query. Human review required before financial/payroll mutations.',
        ]);
    }
}
