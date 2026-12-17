<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class NotificationController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $t = $ctx->tenantId;
        $c = $ctx->companyId;
        $user = $request->user();

        $stored = DB::table('tenant_notifications')
            ->where('tenant_id', $t)
            ->where(function ($q) use ($c): void {
                $q->whereNull('company_id')->orWhere('company_id', $c);
            })
            ->where(function ($q) use ($user): void {
                $q->whereNull('user_id')->orWhere('user_id', $user?->id);
            })
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(fn ($n) => [
                'id' => 'stored-'.$n->id,
                'numeric_id' => $n->id,
                'source' => 'stored',
                'category' => $n->category,
                'severity' => $n->severity,
                'title' => $n->title,
                'message' => $n->message,
                'app_slug' => $n->app_slug,
                'is_read' => (bool) $n->is_read,
                'occurred_at' => $n->created_at,
            ])
            ->all();

        $live = [];

        // 1. IoT active threshold alerts
        if (Schema::hasTable('iot_readings')) {
            $iotAlerts = DB::table('iot_readings as r')
                ->leftJoin('iot_devices as d', 'd.id', '=', 'r.device_id')
                ->where('r.tenant_id', $t)
                ->where('r.company_id', $c)
                ->where('r.is_alert', true)
                ->orderByDesc('r.id')
                ->limit(5)
                ->get(['r.id', 'd.device_code', 'd.name as device_name', 'r.metric_name', 'r.reading_value', 'r.unit', 'r.created_at']);

            foreach ($iotAlerts as $a) {
                $live[] = [
                    'id' => 'iot-'.$a->id,
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'IoT Telemetry',
                    'severity' => 'critical',
                    'title' => "Sensor Alert: {$a->device_code}",
                    'message' => "{$a->device_name} reported {$a->metric_name} = ".number_format((float) $a->reading_value, 2)." {$a->unit}.",
                    'app_slug' => 'iot',
                    'is_read' => false,
                    'occurred_at' => $a->created_at,
                ];
            }
        }

        // 2. Open QMS Non-Conformance Reports
        if (Schema::hasTable('qms_ncrs')) {
            $openNcrs = DB::table('qms_ncrs')
                ->where('tenant_id', $t)
                ->where('company_id', $c)
                ->where('status', '!=', 'closed')
                ->orderByDesc('id')
                ->limit(4)
                ->get(['id', 'ncr_number', 'title', 'severity', 'status', 'created_at']);

            foreach ($openNcrs as $ncr) {
                $live[] = [
                    'id' => 'qms-'.$ncr->id,
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'Quality (QMS)',
                    'severity' => $ncr->severity === 'critical' ? 'critical' : 'warning',
                    'title' => "{$ncr->ncr_number}: {$ncr->title}",
                    'message' => "Severity: {$ncr->severity} • Status: {$ncr->status}. CAPA action required.",
                    'app_slug' => 'qms',
                    'is_read' => false,
                    'occurred_at' => $ncr->created_at,
                ];
            }
        }

        // 3. Submitted Procurement Requisitions awaiting approval
        if (Schema::hasTable('proc_requisitions')) {
            $pendingPrs = DB::table('proc_requisitions')
                ->where('tenant_id', $t)
                ->where('company_id', $c)
                ->where('status', 'submitted')
                ->orderByDesc('id')
                ->limit(4)
                ->get(['id', 'req_number', 'department', 'item_description', 'estimated_cost', 'created_at']);

            foreach ($pendingPrs as $pr) {
                $live[] = [
                    'id' => 'pr-'.$pr->id,
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'Procurement',
                    'severity' => 'warning',
                    'title' => "Approval Needed: {$pr->req_number}",
                    'message' => "{$pr->department} requested {$pr->item_description} ($".number_format((float) $pr->estimated_cost, 2).').',
                    'app_slug' => 'procurement',
                    'is_read' => false,
                    'occurred_at' => $pr->created_at,
                ];
            }
        }

        // 4. Pending HRMS Leave Requests
        if (Schema::hasTable('hr_leaves')) {
            $pendingLeaves = DB::table('hr_leaves')
                ->where('tenant_id', $t)
                ->where('company_id', $c)
                ->where('status', 'pending')
                ->count();
            if ($pendingLeaves > 0) {
                $live[] = [
                    'id' => 'hrms-leaves',
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'HRMS',
                    'severity' => 'info',
                    'title' => "{$pendingLeaves} Pending Leave Request(s)",
                    'message' => 'Employee leave requests are awaiting manager approval in HRMS.',
                    'app_slug' => 'hrms',
                    'is_read' => false,
                    'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 5. Open AR/AP Invoices
        if (Schema::hasTable('acc_invoices')) {
            $openInv = DB::table('acc_invoices')
                ->where('tenant_id', $t)
                ->where('company_id', $c)
                ->where('status', 'issued')
                ->count();
            if ($openInv > 0) {
                $live[] = [
                    'id' => 'acc-invoices',
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'Accounting',
                    'severity' => 'info',
                    'title' => "{$openInv} Open Invoice(s) Awaiting Settlement",
                    'message' => 'Review open AR/AP invoices and record settlements in Accounting.',
                    'app_slug' => 'accounting',
                    'is_read' => false,
                    'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 6. Pending Outbox Events
        if (Schema::hasTable('outbox_events')) {
            $pendingOutbox = DB::table('outbox_events')
                ->where('tenant_id', $t)
                ->where('status', 'pending')
                ->count();
            if ($pendingOutbox > 0) {
                $live[] = [
                    'id' => 'outbox-pending',
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'Event Bus',
                    'severity' => 'warning',
                    'title' => "{$pendingOutbox} Pending Cross-Module Event(s)",
                    'message' => 'Click Sync Outbox Event Bus to deliver pending inter-package events.',
                    'app_slug' => null,
                    'is_read' => false,
                    'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 7. High/Critical Enterprise Risks (ERM)
        if (Schema::hasTable('erm_risks')) {
            $highRisks = DB::table('erm_risks')
                ->where('tenant_id', $t)->where('company_id', $c)
                ->where('status', 'open')->where('score', '>=', 12)
                ->orderByDesc('score')->limit(3)->get(['id', 'risk_code', 'title', 'score', 'created_at']);
            foreach ($highRisks as $rk) {
                $live[] = [
                    'id' => 'risk-'.$rk->id, 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Enterprise Risk', 'severity' => 'critical',
                    'title' => "High Risk ({$rk->score}/25): {$rk->risk_code}",
                    'message' => "{$rk->title} requires active mitigation.",
                    'app_slug' => 'risk', 'is_read' => false, 'occurred_at' => $rk->created_at,
                ];
            }
        }

        // 8. Down Plant Equipment (CMMS)
        if (Schema::hasTable('cmms_equipment')) {
            $downEq = DB::table('cmms_equipment')
                ->where('tenant_id', $t)->where('company_id', $c)
                ->where('status', '!=', 'operational')->count();
            if ($downEq > 0) {
                $live[] = [
                    'id' => 'cmms-down', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Plant CMMS', 'severity' => 'warning',
                    'title' => "{$downEq} Equipment Asset(s) Offline / Maintenance",
                    'message' => 'Inspect active maintenance work orders in Plant Maintenance (CMMS).',
                    'app_slug' => 'maintenance', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 9. At-Risk Customer Renewals & Open RMA Warranties
        if (Schema::hasTable('cs_accounts')) {
            $atRisk = DB::table('cs_accounts')
                ->where('tenant_id', $t)->where('company_id', $c)
                ->where('renewal_status', 'at_risk')->count();
            if ($atRisk > 0) {
                $live[] = [
                    'id' => 'cs-at-risk', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Customer Success', 'severity' => 'warning',
                    'title' => "{$atRisk} At-Risk Customer Renewal(s)",
                    'message' => 'Account health score dropped below 60%. Review in Customer Success.',
                    'app_slug' => 'support', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 10. Pending Corporate Travel Approvals
        if (Schema::hasTable('trv_requests')) {
            $pendTrv = DB::table('trv_requests')
                ->where('tenant_id', $t)->where('company_id', $c)
                ->where('status', 'requested')->count();
            if ($pendTrv > 0) {
                $live[] = [
                    'id' => 'travel-pending', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Corporate Travel', 'severity' => 'info',
                    'title' => "{$pendTrv} Travel Request(s) Pending Approval",
                    'message' => 'Approve or reject pending business travel budgets.',
                    'app_slug' => 'travel', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 11. Pending Package Approvals across all 30 apps
        if (Schema::hasTable('package_approvals')) {
            $pendApp = DB::table('package_approvals')
                ->where('tenant_id', $t)->where('company_id', $c)
                ->where('status', 'pending')->orderByDesc('id')->limit(3)->get(['id', 'app_slug', 'title', 'amount', 'created_at']);
            foreach ($pendApp as $ap) {
                $live[] = [
                    'id' => 'pkg-app-'.$ap->id, 'numeric_id' => null, 'source' => 'live',
                    'category' => strtoupper($ap->app_slug).' Approval', 'severity' => 'warning',
                    'title' => "Approval Needed: {$ap->title}",
                    'message' => 'Pending sign-off in '.strtoupper($ap->app_slug).($ap->amount > 0 ? ' ($'.number_format((float) $ap->amount, 2).')' : '').'.',
                    'app_slug' => $ap->app_slug, 'is_read' => false, 'occurred_at' => $ap->created_at,
                ];
            }
        }

        // 12. Open Construction RFIs & Submitted Subcontractor RA Bills
        if (Schema::hasTable('con_rfis')) {
            $openRfis = DB::table('con_rfis')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'open')->count();
            if ($openRfis > 0) {
                $live[] = [
                    'id' => 'con-rfis', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Construction RFI', 'severity' => 'warning',
                    'title' => "{$openRfis} Open Engineering RFI(s)",
                    'message' => 'Site engineers are awaiting drawing/technical clarification in Construction.',
                    'app_slug' => 'construction', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        if (Schema::hasTable('sub_ra_bills')) {
            $subRa = DB::table('sub_ra_bills')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'submitted')->count();
            if ($subRa > 0) {
                $live[] = [
                    'id' => 'sub-ra-bills', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'RA Billing', 'severity' => 'warning',
                    'title' => "{$subRa} Subcontractor RA Bill(s) Awaiting QS Certification",
                    'message' => 'Review progress billing & retention holdbacks in Subcontractors & RA Billing.',
                    'app_slug' => 'subcontract', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 13. Printing Pre-Press Pending Proofs & Low Substrate Stock
        if (Schema::hasTable('prt_proofs')) {
            $pendProofs = DB::table('prt_proofs')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'pending_proof')->count();
            if ($pendProofs > 0) {
                $live[] = [
                    'id' => 'prt-proofs', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Pre-Press Proof', 'severity' => 'warning',
                    'title' => "{$pendProofs} Artwork Proof(s) Awaiting Client Approval",
                    'message' => 'Approve pre-press color proofs before releasing plates to the press floor.',
                    'app_slug' => 'printing', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 14. Digital Agency Content Awaiting Client Review
        if (Schema::hasTable('agy_content_calendar')) {
            $pendContent = DB::table('agy_content_calendar')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'client_review')->count();
            if ($pendContent > 0) {
                $live[] = [
                    'id' => 'agy-content', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Agency Content', 'severity' => 'info',
                    'title' => "{$pendContent} Social/Brand Deliverable(s) Pending Client Review",
                    'message' => 'Approve scheduled creatives in Digital Agency & Branding.',
                    'app_slug' => 'agency', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 15. Cybersecurity VAPT Critical/High Findings & Expiring SSL/Domains
        if (Schema::hasTable('it_security_audits')) {
            $critSec = DB::table('it_security_audits')->where('tenant_id', $t)->where('company_id', $c)
                ->where('status', '!=', 'retested_closed')->whereIn('severity', ['critical', 'high'])->count();
            if ($critSec > 0) {
                $live[] = [
                    'id' => 'it-cyber-vapt', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Cybersecurity VAPT', 'severity' => 'critical',
                    'title' => "{$critSec} Open Critical/High Vulnerability Finding(s)",
                    'message' => 'Remediate & retest open CVE/OWASP findings in IT Dev & Cybersecurity.',
                    'app_slug' => 'itstudio', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        if (Schema::hasTable('it_domains_ssl')) {
            $sslWarn = DB::table('it_domains_ssl')->where('tenant_id', $t)->where('company_id', $c)
                ->whereIn('ssl_status', ['expiring_soon', 'expired'])->count();
            if ($sslWarn > 0) {
                $live[] = [
                    'id' => 'it-ssl-warn', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Domains & SSL', 'severity' => 'warning',
                    'title' => "{$sslWarn} Client Domain / SSL Certificate(s) Expiring",
                    'message' => 'Renew expiring SSL certificates & domains in IT Dev & Cybersecurity.',
                    'app_slug' => 'itstudio', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 16. Consultancy Milestones Awaiting Client Sign-Off
        if (Schema::hasTable('cns_milestones')) {
            $revMs = DB::table('cns_milestones')->where('tenant_id', $t)->where('company_id', $c)->where('status', 'client_review')->count();
            if ($revMs > 0) {
                $live[] = [
                    'id' => 'cns-milestones', 'numeric_id' => null, 'source' => 'live',
                    'category' => 'Consultancy PSA', 'severity' => 'info',
                    'title' => "{$revMs} Advisory Milestone(s) Pending Client Sign-Off",
                    'message' => 'Follow up on client sign-off to trigger milestone billing in Consultancy.',
                    'app_slug' => 'consultancy', 'is_read' => false, 'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        // 17. Super Admin Open Suspension Appeals
        if ((bool) ($user?->is_super_admin ?? false) && Schema::hasTable('support_messages')) {
            $appeals = DB::table('support_messages')->where('status', 'open')->count();
            if ($appeals > 0) {
                $live[] = [
                    'id' => 'super-appeals',
                    'numeric_id' => null,
                    'source' => 'live',
                    'category' => 'Super Admin',
                    'severity' => 'critical',
                    'title' => "{$appeals} Open Suspended-Account Appeal(s)",
                    'message' => 'Suspended tenant owners have sent messages in the Super Admin Console.',
                    'app_slug' => 'super-admin',
                    'is_read' => false,
                    'occurred_at' => now('UTC')->toIso8601String(),
                ];
            }
        }

        $items = array_merge($live, $stored);
        $unreadCount = count(array_filter($items, fn (array $i) => ! $i['is_read']));
        $criticalCount = count(array_filter($items, fn (array $i) => ! $i['is_read'] && $i['severity'] === 'critical'));
        $warningCount = count(array_filter($items, fn (array $i) => ! $i['is_read'] && $i['severity'] === 'warning'));

        return response()->json([
            'notifications' => $items,
            'unread_count' => $unreadCount,
            'counts' => [
                'total' => count($items),
                'unread' => $unreadCount,
                'critical' => $criticalCount,
                'warning' => $warningCount,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'category' => ['nullable', 'string', 'max:60'],
            'severity' => ['nullable', Rule::in(['info', 'success', 'warning', 'critical'])],
            'title' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:1000'],
            'app_slug' => ['nullable', 'string', 'max:60'],
        ]);

        $id = DB::table('tenant_notifications')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'user_id' => null,
            'category' => $v['category'] ?? 'Team Alert',
            'severity' => $v['severity'] ?? 'info',
            'title' => $v['title'],
            'message' => $v['message'],
            'app_slug' => $v['app_slug'] ?? null,
            'is_read' => false,
            'read_at' => null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('tenant_notifications')->find($id)], 201);
    }

    public function markRead(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('tenant_notifications')
            ->where('tenant_id', $ctx->tenantId)
            ->where('id', $id)
            ->update([
                'is_read' => true,
                'read_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        return response()->json(['marked_read' => true]);
    }

    public function markAllRead(): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('tenant_notifications')
            ->where('tenant_id', $ctx->tenantId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        return response()->json(['marked_read_count' => $updated]);
    }
}
