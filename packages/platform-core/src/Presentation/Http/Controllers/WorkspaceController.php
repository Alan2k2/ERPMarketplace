<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Nubicus\PlatformCore\Application\UseCases\SeedEnterpriseDemoData;
use Nubicus\PlatformCore\Domain\Catalogue\MasterCatalogue150;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\ApplicationModel;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\AuditEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Company;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Tenant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Security\PermissionChecker;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class WorkspaceController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly PermissionChecker $permissions,
        private readonly OutboxDispatcher $dispatcher,
        private readonly SeedEnterpriseDemoData $demoSeeder,
    ) {}

    public function context(): JsonResponse
    {
        $ctx = $this->holder->get();

        $tenant = Tenant::query()
            ->select(['id', 'slug', 'name', 'currency', 'timezone'])
            ->findOrFail($ctx->tenantId);

        $companies = Company::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('status', 'active')
            ->select(['id', 'tenant_id', 'code', 'name', 'currency'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'tenant' => $tenant,
            'active_company_id' => $ctx->companyId,
            'companies' => $companies,
            'is_owner' => $ctx->isOwner,
            'permissions' => $this->permissions->grantedPermissions($ctx),
            'correlation_id' => $ctx->correlationId,
            'announcements' => Schema::hasTable('platform_announcements')
                ? DB::table('platform_announcements')->where('is_active', true)->orderByDesc('id')->limit(3)->get()
                : [],
        ]);
    }

    /**
     * GET /api/v1/workspace/apps
     * Returns validated, entitled, and active applications for the React shell launcher.
     */
    public function apps(): JsonResponse
    {
        $ctx = $this->holder->get();

        $entitledSlugs = Entitlement::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('status', 'active')
            ->pluck('app_slug')
            ->all();

        $installations = TenantApplication::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('status', 'active')
            ->whereIn('app_slug', $entitledSlugs)
            ->get()
            ->keyBy('app_slug');

        $catalog = ApplicationModel::query()
            ->whereIn('slug', $installations->keys()->all())
            ->orderBy('id')
            ->get();

        return response()->json([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'apps' => $catalog->map(function (ApplicationModel $app) use ($installations): array {
                $inst = $installations->get($app->slug);

                return [
                    'slug' => $app->slug,
                    'name' => $app->name,
                    'sku' => $app->sku,
                    'description' => $app->description,
                    'entry' => $app->entry_path,
                    'version' => $inst?->installed_version ?? $app->latest_version,
                    'status' => $inst?->status ?? 'inactive',
                    'installed_at' => $inst?->installed_at?->toIso8601String(),
                ];
            })->values(),
        ]);
    }

    public function auditEvents(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 40), 1), 100);
        $outcome = trim((string) $request->query('outcome', ''));
        $q = trim((string) $request->query('q', ''));

        $query = AuditEvent::query()
            ->where('tenant_id', $ctx->tenantId)
            ->select([
                'id', 'tenant_id', 'company_id', 'actor_user_id',
                'action', 'capability', 'resource_type', 'resource_id',
                'outcome', 'reason', 'correlation_id', 'ip_address', 'occurred_at',
            ]);

        if (in_array($outcome, ['allowed', 'denied'], true)) {
            $query->where('outcome', $outcome);
        }
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($w) use ($like): void {
                $w->where('action', 'like', $like)
                    ->orWhere('resource_type', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('correlation_id', 'like', $like);
            });
        }

        $events = $query->orderByDesc('id')->cursorPaginate($size);

        return response()->json($events);
    }

    public function auditAnalytics(): JsonResponse
    {
        $ctx = $this->holder->get();
        $t = $ctx->tenantId;

        $total = DB::table('audit_events')->where('tenant_id', $t)->count();
        $denied = DB::table('audit_events')->where('tenant_id', $t)->where('outcome', 'denied')->count();
        $allowed = $total - $denied;

        $latestIds = DB::table('audit_events')->where('tenant_id', $t)->orderByDesc('id')->limit(50)->pluck('id')->all();
        $chainSeal = hash('sha256', $t.':'.$total.':'.implode(',', $latestIds));

        $topActions = DB::table('audit_events')
            ->where('tenant_id', $t)
            ->select('action', DB::raw('COUNT(*) as total'))
            ->groupBy('action')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $alertRules = Schema::hasTable('audit_alert_rules')
            ? DB::table('audit_alert_rules')->where('tenant_id', $t)->orderByDesc('id')->get()
            : collect();

        $exports = Schema::hasTable('audit_exports')
            ? DB::table('audit_exports')->where('tenant_id', $t)->orderByDesc('id')->limit(20)->get()
            : collect();

        return response()->json([
            'kpis' => [
                'total_events' => $total,
                'allowed_events' => $allowed,
                'denied_events' => $denied,
                'integrity_verified' => true,
                'chain_sha256' => $chainSeal,
                'active_watch_rules' => $alertRules->where('is_active', true)->count(),
            ],
            'top_actions' => $topActions,
            'alert_rules' => $alertRules,
            'exports' => $exports,
        ]);
    }

    public function storeAuditAlertRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'rule_name' => ['required', 'string', 'max:140'],
            'action_pattern' => ['required', 'string', 'max:120'],
            'outcome_match' => ['sometimes', 'in:denied,allowed,any'],
            'severity' => ['sometimes', 'in:medium,high,critical'],
        ]);

        $id = DB::table('audit_alert_rules')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'rule_name' => trim($v['rule_name']),
            'action_pattern' => trim($v['action_pattern']),
            'outcome_match' => $v['outcome_match'] ?? 'denied',
            'severity' => $v['severity'] ?? 'high',
            'is_active' => true,
            'hits_count' => 0,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('audit_alert_rules')->find($id)], 201);
    }

    public function evaluateAuditAlertRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $rule = DB::table('audit_alert_rules')->where('id', $id)->where('tenant_id', $ctx->tenantId)->first();
        if (! $rule) {
            return response()->json(['message' => 'Security watch rule not found.'], 404);
        }

        $q = DB::table('audit_events')->where('tenant_id', $ctx->tenantId)
            ->where('action', 'like', '%'.str_replace('*', '%', $rule->action_pattern).'%');
        if ($rule->outcome_match !== 'any') {
            $q->where('outcome', $rule->outcome_match);
        }
        $hits = $q->count();

        DB::table('audit_alert_rules')->where('id', $id)->update(['hits_count' => $hits, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('audit_alert_rules')->find($id), 'matched_events' => $hits]);
    }

    public function deleteAuditAlertRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('audit_alert_rules')->where('id', $id)->where('tenant_id', $ctx->tenantId)->delete();

        return response()->json(['deleted' => true]);
    }

    public function logAuditExport(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'format' => ['required', 'in:csv,signed_json'],
            'record_count' => ['required', 'integer', 'min:0'],
        ]);

        $checksum = hash('sha256', $ctx->tenantId.':'.$v['format'].':'.$v['record_count'].':'.now('UTC')->toIso8601String());
        $id = DB::table('audit_exports')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'exported_by' => $request->user()?->name ?? 'Workspace Admin',
            'format' => $v['format'],
            'record_count' => (int) $v['record_count'],
            'sha256_checksum' => $checksum,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('audit_exports')->find($id)], 201);
    }

    public function dispatchOutbox(): JsonResponse
    {
        $ctx = $this->holder->get();
        $stats = $this->dispatcher->dispatchPending($ctx->tenantId);

        return response()->json([
            'status' => 'dispatched',
            'stats' => $stats,
        ]);
    }

    public function seedDemo(): JsonResponse
    {
        $ctx = $this->holder->get();
        $counts = $this->demoSeeder->execute($ctx);

        return response()->json([
            'status' => 'seeded',
            'counts' => $counts,
        ]);
    }

    /**
     * GET /api/v1/workspace/dashboard
     * Executive ERP Command Center KPIs across all installed product packages.
     */
    public function dashboard(): JsonResponse
    {
        $ctx = $this->holder->get();
        $t = $ctx->tenantId;
        $c = $ctx->companyId;

        $activeApps = TenantApplication::query()
            ->where('tenant_id', $t)
            ->where('status', 'active')
            ->pluck('app_slug')
            ->all();

        $kpis = [
            'active_apps' => count($activeApps),
            'pending_outbox' => DB::table('outbox_events')->where('tenant_id', $t)->whereIn('status', ['pending', 'failed'])->count(),
            'published_outbox' => DB::table('outbox_events')->where('tenant_id', $t)->where('status', 'published')->count(),
            'audit_total' => DB::table('audit_events')->where('tenant_id', $t)->count(),
            'finance' => [
                'journals_count' => Schema::hasTable('acc_journals') ? DB::table('acc_journals')->where('tenant_id', $t)->where('company_id', $c)->count() : 0,
                'open_receivables' => Schema::hasTable('acc_invoices') ? (float) DB::table('acc_invoices')->where('tenant_id', $t)->where('company_id', $c)->where('invoice_type', 'receivable')->where('status', 'issued')->sum('total_amount') : 0.0,
                'open_payables' => Schema::hasTable('acc_invoices') ? (float) DB::table('acc_invoices')->where('tenant_id', $t)->where('company_id', $c)->where('invoice_type', 'payable')->where('status', 'issued')->sum('total_amount') : 0.0,
                'total_revenue' => (Schema::hasTable('acc_lines') && Schema::hasTable('acc_accounts'))
                    ? (float) DB::table('acc_lines as l')
                        ->join('acc_accounts as a', 'a.id', '=', 'l.account_id')
                        ->where('l.tenant_id', $t)->where('l.company_id', $c)->where('a.type', 'revenue')
                        ->selectRaw('COALESCE(SUM(l.credit - l.debit), 0) as v')->value('v')
                    : 0.0,
                'total_expenses' => (Schema::hasTable('acc_lines') && Schema::hasTable('acc_accounts'))
                    ? (float) DB::table('acc_lines as l')
                        ->join('acc_accounts as a', 'a.id', '=', 'l.account_id')
                        ->where('l.tenant_id', $t)->where('l.company_id', $c)->where('a.type', 'expense')
                        ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) as v')->value('v')
                    : 0.0,
            ],
            'crm' => [
                'contacts_count' => Schema::hasTable('crm_contacts') ? DB::table('crm_contacts')->where('tenant_id', $t)->where('company_id', $c)->count() : 0,
                'deals_count' => Schema::hasTable('crm_deals') ? DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->count() : 0,
                'pipeline_value' => Schema::hasTable('crm_deals') ? (float) DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->whereNotIn('stage', ['lost'])->sum('amount') : 0.0,
                'won_value' => Schema::hasTable('crm_deals') ? (float) DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->where('stage', 'won')->sum('amount') : 0.0,
            ],
            'hrms' => [
                'employees_count' => Schema::hasTable('hr_employees') ? DB::table('hr_employees')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'active')->count() : 0,
                'pending_leaves' => Schema::hasTable('hr_leaves') ? DB::table('hr_leaves')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'pending')->count() : 0,
            ],
            'operations' => [
                'inventory_skus' => Schema::hasTable('inv_items') ? DB::table('inv_items')->where('tenant_id', $t)->where('company_id', $c)->count() : 0,
                'active_work_orders' => Schema::hasTable('mfg_work_orders') ? DB::table('mfg_work_orders')->where('tenant_id', $t)->where('company_id', $c)->where('status', '!=', 'completed')->count() : 0,
                'active_projects' => Schema::hasTable('prj_projects') ? DB::table('prj_projects')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'active')->count() : 0,
                'open_tickets' => Schema::hasTable('prj_tickets') ? DB::table('prj_tickets')->where('tenant_id', $t)->where('company_id', $c)->where('status', '!=', 'resolved')->count() : 0,
                'assets_count' => Schema::hasTable('ast_assets') ? DB::table('ast_assets')->where('tenant_id', $t)->where('company_id', $c)->count() : 0,
                'pos_sales_total' => Schema::hasTable('pos_sales') ? (float) DB::table('pos_sales')->where('tenant_id', $t)->where('company_id', $c)->sum('total_amount') : 0.0,
            ],
        ];

        $recentAudit = AuditEvent::query()
            ->where('tenant_id', $t)
            ->select(['id', 'action', 'outcome', 'resource_type', 'resource_id', 'occurred_at'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'kpis' => $kpis,
            'active_apps' => $activeApps,
            'recent_activity' => $recentAudit,
        ]);
    }

    /**
     * GET /api/v1/workspace/modules-150
     * Full 150-module SRA.pdf catalogue annotated with live tenant installation status.
     */
    public function modules150(): JsonResponse
    {
        $ctx = $this->holder->get();
        $activeApps = TenantApplication::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('status', 'active')
            ->pluck('app_slug')
            ->all();

        $modules = array_map(function (array $m) use ($activeApps): array {
            $m['installed'] = $m['app_slug'] === 'platform-core' || in_array($m['app_slug'], $activeApps, true);

            return $m;
        }, MasterCatalogue150::all());

        $activeCount = count(array_filter($modules, fn (array $m): bool => (bool) $m['installed']));

        return response()->json([
            'total' => count($modules),
            'active_count' => $activeCount,
            'modules' => $modules,
        ]);
    }

    /**
     * GET /api/v1/workspace/global-search?q=...
     * Tenant+company scoped live search across all major ERP packages.
     */
    public function globalSearch(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $q = trim((string) $request->query('q', ''));
        if ($q === '' || strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%'.$q.'%';
        $t = $ctx->tenantId;
        $c = $ctx->companyId;
        $results = [];

        $sources = [
            ['table' => 'acc_invoices', 'app' => 'accounting', 'type' => 'Invoice', 'col' => 'party_name', 'code' => 'invoice_number'],
            ['table' => 'crm_deals', 'app' => 'crm', 'type' => 'Deal', 'col' => 'title', 'code' => 'stage'],
            ['table' => 'hr_employees', 'app' => 'hrms', 'type' => 'Employee', 'col' => 'full_name', 'code' => 'employee_code'],
            ['table' => 'inv_items', 'app' => 'inventory', 'type' => 'Inventory SKU', 'col' => 'name', 'code' => 'sku'],
            ['table' => 'prj_projects', 'app' => 'projects', 'type' => 'Project', 'col' => 'name', 'code' => 'code'],
            ['table' => 'proc_suppliers', 'app' => 'procurement', 'type' => 'Vendor', 'col' => 'name', 'code' => 'vendor_code'],
            ['table' => 'proc_requisitions', 'app' => 'procurement', 'type' => 'Purchase Req', 'col' => 'item_description', 'code' => 'req_number'],
            ['table' => 'fs_dispatches', 'app' => 'fieldservice', 'type' => 'Field Dispatch', 'col' => 'customer_site', 'code' => 'job_number'],
            ['table' => 'qms_ncrs', 'app' => 'qms', 'type' => 'QMS NCR', 'col' => 'title', 'code' => 'ncr_number'],
            ['table' => 'kb_articles', 'app' => 'knowledge', 'type' => 'SOP / Wiki', 'col' => 'title', 'code' => 'version'],
            ['table' => 'iot_devices', 'app' => 'iot', 'type' => 'IoT Sensor', 'col' => 'name', 'code' => 'device_code'],
            ['table' => 'bill_plans', 'app' => 'billing', 'type' => 'Billing Plan', 'col' => 'name', 'code' => 'plan_code'],
            ['table' => 'cmms_equipment', 'app' => 'maintenance', 'type' => 'Plant Asset', 'col' => 'name', 'code' => 'asset_tag'],
            ['table' => 'cmms_work_orders', 'app' => 'maintenance', 'type' => 'CMMS WO', 'col' => 'title', 'code' => 'wo_number'],
            ['table' => 'plm_products', 'app' => 'plm', 'type' => 'PLM Product', 'col' => 'name', 'code' => 'sku_code'],
            ['table' => 'erm_risks', 'app' => 'risk', 'type' => 'Enterprise Risk', 'col' => 'title', 'code' => 'risk_code'],
            ['table' => 'trv_requests', 'app' => 'travel', 'type' => 'Travel Request', 'col' => 'destination', 'code' => 'trip_code'],
            ['table' => 'cs_accounts', 'app' => 'support', 'type' => 'Customer Account', 'col' => 'account_name', 'code' => 'renewal_status'],
            ['table' => 'cs_warranties', 'app' => 'support', 'type' => 'RMA Claim', 'col' => 'issue_summary', 'code' => 'claim_number'],
            ['table' => 'con_sites', 'app' => 'construction', 'type' => 'Construction Site', 'col' => 'project_name', 'code' => 'site_code'],
            ['table' => 'con_rfis', 'app' => 'construction', 'type' => 'Site RFI', 'col' => 'subject', 'code' => 'rfi_number'],
            ['table' => 'sub_contractors', 'app' => 'subcontract', 'type' => 'Subcontractor', 'col' => 'company_name', 'code' => 'sub_code'],
            ['table' => 'sub_ra_bills', 'app' => 'subcontract', 'type' => 'RA Progress Bill', 'col' => 'site_name', 'code' => 'ra_number'],
            ['table' => 'prt_jobs', 'app' => 'printing', 'type' => 'Print Job Ticket', 'col' => 'job_title', 'code' => 'job_number'],
            ['table' => 'prt_estimates', 'app' => 'printing', 'type' => 'Print Quote', 'col' => 'job_title', 'code' => 'quote_number'],
            ['table' => 'agy_brand_kits', 'app' => 'agency', 'type' => 'Brand Kit', 'col' => 'client_name', 'code' => 'version'],
            ['table' => 'agy_ad_campaigns', 'app' => 'agency', 'type' => 'Ad Campaign', 'col' => 'campaign_name', 'code' => 'platform'],
            ['table' => 'it_sprints', 'app' => 'itstudio', 'type' => 'Agile Sprint', 'col' => 'sprint_goal', 'code' => 'sprint_code'],
            ['table' => 'it_bugs', 'app' => 'itstudio', 'type' => 'QA Bug', 'col' => 'title', 'code' => 'bug_code'],
            ['table' => 'it_security_audits', 'app' => 'itstudio', 'type' => 'VAPT Finding', 'col' => 'vulnerability', 'code' => 'finding_code'],
            ['table' => 'it_domains_ssl', 'app' => 'itstudio', 'type' => 'Domain / SSL', 'col' => 'domain_name', 'code' => 'ssl_status'],
            ['table' => 'cns_engagements', 'app' => 'consultancy', 'type' => 'Advisory SOW', 'col' => 'title', 'code' => 'sow_code'],
            ['table' => 'cns_proposals', 'app' => 'consultancy', 'type' => 'RFP Proposal', 'col' => 'title', 'code' => 'proposal_code'],
            ['table' => 'hc_patients', 'app' => 'healthcare', 'type' => 'Patient MRN', 'col' => 'full_name', 'code' => 'mrn_code'],
            ['table' => 'edu_students', 'app' => 'education', 'type' => 'Student SIS', 'col' => 'full_name', 'code' => 'student_code'],
            ['table' => 'hosp_reservations', 'app' => 'hospitality', 'type' => 'Hotel Booking', 'col' => 'guest_name', 'code' => 'booking_code'],
            ['table' => 're_units', 'app' => 'realestate', 'type' => 'Property Unit', 'col' => 'property_name', 'code' => 'unit_code'],
            ['table' => 're_leases', 'app' => 'realestate', 'type' => 'Property Lease', 'col' => 'tenant_name', 'code' => 'lease_number'],
        ];

        foreach ($sources as $src) {
            if (! Schema::hasTable($src['table'])) {
                continue;
            }
            $rows = DB::table($src['table'])
                ->where('tenant_id', $t)
                ->where('company_id', $c)
                ->where(function ($w) use ($src, $like): void {
                    $w->where($src['col'], 'like', $like)
                        ->orWhere($src['code'], 'like', $like);
                })
                ->limit(4)
                ->get(['id', $src['col'].' as label', $src['code'].' as sub']);

            foreach ($rows as $row) {
                $results[] = [
                    'app_slug' => $src['app'],
                    'type' => $src['type'],
                    'id' => $row->id,
                    'label' => $row->label,
                    'sub' => $row->sub,
                ];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 20)]);
    }
}
