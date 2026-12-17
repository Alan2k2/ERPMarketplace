<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class PlatformCoreHubController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $t = $ctx->tenantId;
        $c = $ctx->companyId;

        $connectors = Schema::hasTable('core_lead_connectors')
            ? DB::table('core_lead_connectors')->where('tenant_id', $t)->where('company_id', $c)->orderBy('provider')->get()
            : collect();

        $leads = Schema::hasTable('core_captured_leads')
            ? DB::table('core_captured_leads')->where('tenant_id', $t)->where('company_id', $c)->orderByDesc('id')->limit(50)->get()
            : collect();

        $mailConfig = Schema::hasTable('core_mail_configs')
            ? DB::table('core_mail_configs')->where('tenant_id', $t)->where('company_id', $c)->first()
            : null;

        $mailLogs = Schema::hasTable('core_mail_logs')
            ? DB::table('core_mail_logs')->where('tenant_id', $t)->where('company_id', $c)->orderByDesc('id')->limit(30)->get()
            : collect();

        $messages = Schema::hasTable('core_messages')
            ? DB::table('core_messages')->where('tenant_id', $t)->where('company_id', $c)->orderByDesc('is_pinned')->orderByDesc('id')->limit(50)->get()
            : collect();

        $prefs = Schema::hasTable('core_notification_prefs')
            ? DB::table('core_notification_prefs')->where('tenant_id', $t)->where('company_id', $c)->orderBy('event_category')->get()
            : collect();

        $taxRules = Schema::hasTable('core_tax_rules')
            ? DB::table('core_tax_rules')->where('tenant_id', $t)->where('company_id', $c)->orderBy('tax_code')->get()
            : collect();

        $approvalRules = Schema::hasTable('core_approval_rules')
            ? DB::table('core_approval_rules')->where('tenant_id', $t)->where('company_id', $c)->orderByDesc('id')->get()
            : collect();

        $uoms = Schema::hasTable('core_uoms')
            ? DB::table('core_uoms')->where('tenant_id', $t)->where('company_id', $c)->orderBy('uom_code')->get()
            : collect();

        $holidays = Schema::hasTable('core_holidays')
            ? DB::table('core_holidays')->where('tenant_id', $t)->where('company_id', $c)->orderBy('holiday_date')->get()
            : collect();

        return response()->json([
            'connectors' => $connectors,
            'captured_leads' => $leads,
            'mail_config' => $mailConfig,
            'mail_logs' => $mailLogs,
            'messages' => $messages,
            'notification_prefs' => $prefs,
            'tax_rules' => $taxRules,
            'approval_rules' => $approvalRules,
            'uoms' => $uoms,
            'holidays' => $holidays,
        ]);
    }

    // ─── Lead Generation Connectors (Meta, Justdial, IndiaMART, etc.) ───
    public function saveConnector(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'provider' => ['required', Rule::in(['meta', 'justdial', 'indiamart', 'google_ads', 'tradeindia', 'linkedin', 'whatsapp', 'custom'])],
            'display_name' => ['required', 'string', 'max:120'],
            'api_key_or_token' => ['nullable', 'string', 'max:255'],
            'auto_assign_crm' => ['sometimes', 'boolean'],
        ]);

        $now = now('UTC');
        $existing = DB::table('core_lead_connectors')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('provider', $v['provider'])->first();

        $secret = $existing?->webhook_secret ?? ('whsec_'.bin2hex(random_bytes(10)));

        DB::table('core_lead_connectors')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId, 'provider' => $v['provider']],
            [
                'display_name' => trim($v['display_name']),
                'api_key_or_token' => $v['api_key_or_token'] ?? ($existing?->api_key_or_token ?? null),
                'webhook_secret' => $secret,
                'auto_assign_crm' => (bool) ($v['auto_assign_crm'] ?? true),
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $existing?->created_at ?? $now,
            ]
        );

        $row = DB::table('core_lead_connectors')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('provider', $v['provider'])->first();

        return response()->json(['data' => $row], 201);
    }

    public function toggleConnector(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $row = DB::table('core_lead_connectors')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        if (! $row) {
            return response()->json(['message' => 'Connector not found.'], 404);
        }
        DB::table('core_lead_connectors')->where('id', $id)->update(['is_active' => ! ((bool) $row->is_active), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_lead_connectors')->find($id)]);
    }

    public function captureLead(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'provider' => ['required', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:140'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'inquiry' => ['required', 'string', 'max:240'],
        ]);

        $now = now('UTC');
        $count = DB::table('core_captured_leads')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('core_captured_leads')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'lead_code' => sprintf('LD-%05d', $count + 1),
            'provider' => strtolower($v['provider']),
            'full_name' => trim($v['full_name']),
            'phone' => $v['phone'] ?? null,
            'email' => $v['email'] ?? null,
            'inquiry' => trim($v['inquiry']),
            'status' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('core_lead_connectors')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('provider', strtolower($v['provider']))
            ->update([
                'leads_captured' => DB::raw('leads_captured + 1'),
                'last_sync_at' => $now,
                'updated_at' => $now,
            ]);

        if (Schema::hasTable('workspace_notifications')) {
            DB::table('workspace_notifications')->insert([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'category' => 'Lead Capture',
                'severity' => 'info',
                'title' => 'New '.strtoupper($v['provider']).' Lead: '.$v['full_name'],
                'message' => $v['inquiry'],
                'app_slug' => 'crm',
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json(['data' => DB::table('core_captured_leads')->find($id)], 201);
    }

    public function updateLeadStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'converted'])]]);
        DB::table('core_captured_leads')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_captured_leads')->find($id)]);
    }

    // ─── Enterprise Mailing & SMTP Hub ──────────────────────────────────
    public function saveMailConfig(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'driver' => ['required', Rule::in(['smtp', 'ses', 'sendgrid', 'postmark', 'm365', 'google'])],
            'host' => ['required', 'string', 'max:160'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'from_name' => ['required', 'string', 'max:120'],
            'from_email' => ['required', 'email', 'max:160'],
        ]);
        $now = now('UTC');
        DB::table('core_mail_configs')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId],
            [
                'driver' => $v['driver'],
                'host' => trim($v['host']),
                'port' => (int) $v['port'],
                'from_name' => trim($v['from_name']),
                'from_email' => trim($v['from_email']),
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['data' => DB::table('core_mail_configs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first()]);
    }

    public function sendMail(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'recipient' => ['required', 'email', 'max:180'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:4000'],
        ]);
        $cfg = DB::table('core_mail_configs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        $id = DB::table('core_mail_logs')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'recipient' => trim($v['recipient']),
            'subject' => trim($v['subject']),
            'body' => trim($v['body']),
            'driver' => $cfg?->driver ?? 'smtp',
            'status' => 'sent',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_mail_logs')->find($id)], 201);
    }

    // ─── Internal Team Messaging System ─────────────────────────────────
    public function sendMessage(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'channel' => ['nullable', 'string', 'max:64'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'priority' => ['sometimes', Rule::in(['normal', 'urgent'])],
        ]);
        $id = DB::table('core_messages')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'channel' => $v['channel'] ?? '#general',
            'sender_name' => $request->user()?->name ?? 'Workspace Member',
            'recipient_name' => $v['recipient_name'] ?? null,
            'body' => trim($v['body']),
            'priority' => $v['priority'] ?? 'normal',
            'is_pinned' => false,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_messages')->find($id)], 201);
    }

    public function pinMessage(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $msg = DB::table('core_messages')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        if (! $msg) {
            return response()->json(['message' => 'Message not found.'], 404);
        }
        DB::table('core_messages')->where('id', $id)->update(['is_pinned' => ! ((bool) $msg->is_pinned), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_messages')->find($id)]);
    }

    // ─── Granular Notification Controls ─────────────────────────────────
    public function saveNotificationPref(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'event_category' => ['required', 'string', 'max:64'],
            'in_app_enabled' => ['required', 'boolean'],
            'email_enabled' => ['required', 'boolean'],
            'whatsapp_enabled' => ['required', 'boolean'],
            'webhook_enabled' => ['required', 'boolean'],
            'digest_mode' => ['sometimes', Rule::in(['instant', 'hourly', 'daily'])],
        ]);
        $now = now('UTC');
        DB::table('core_notification_prefs')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId, 'event_category' => trim($v['event_category'])],
            [
                'in_app_enabled' => (bool) $v['in_app_enabled'],
                'email_enabled' => (bool) $v['email_enabled'],
                'whatsapp_enabled' => (bool) $v['whatsapp_enabled'],
                'webhook_enabled' => (bool) $v['webhook_enabled'],
                'digest_mode' => $v['digest_mode'] ?? 'instant',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $row = DB::table('core_notification_prefs')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('event_category', trim($v['event_category']))->first();

        return response()->json(['data' => $row]);
    }

    // ─── Multi-Tax GST/VAT/TDS Rules Engine ─────────────────────────────
    public function storeTaxRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'tax_code' => ['required', 'string', 'max:32'],
            'tax_name' => ['required', 'string', 'max:120'],
            'rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_type' => ['sometimes', Rule::in(['exclusive', 'inclusive'])],
            'region' => ['nullable', 'string', 'max:64'],
        ]);
        $code = strtoupper(trim($v['tax_code']));
        $now = now('UTC');
        DB::table('core_tax_rules')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId, 'tax_code' => $code],
            [
                'tax_name' => trim($v['tax_name']),
                'rate_pct' => number_format((float) $v['rate_pct'], 4, '.', ''),
                'tax_type' => $v['tax_type'] ?? 'exclusive',
                'region' => $v['region'] ?? 'Global',
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['data' => DB::table('core_tax_rules')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('tax_code', $code)->first()], 201);
    }

    public function toggleTaxRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $row = DB::table('core_tax_rules')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        if (! $row) {
            return response()->json(['message' => 'Tax rule not found.'], 404);
        }
        DB::table('core_tax_rules')->where('id', $id)->update(['is_active' => ! ((bool) $row->is_active), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_tax_rules')->find($id)]);
    }

    // ─── Global Approval Matrix & Delegation Rules ──────────────────────
    public function storeApprovalRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'module_scope' => ['nullable', 'string', 'max:48'],
            'rule_name' => ['required', 'string', 'max:140'],
            'min_amount' => ['required', 'numeric', 'min:0'],
            'approver_role' => ['required', 'string', 'max:80'],
            'backup_delegate' => ['nullable', 'string', 'max:120'],
            'sla_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
        ]);
        $id = DB::table('core_approval_rules')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'module_scope' => $v['module_scope'] ?? 'ALL',
            'rule_name' => trim($v['rule_name']),
            'min_amount' => number_format((float) $v['min_amount'], 4, '.', ''),
            'approver_role' => trim($v['approver_role']),
            'backup_delegate' => $v['backup_delegate'] ?? null,
            'sla_hours' => (int) ($v['sla_hours'] ?? 24),
            'is_active' => true,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_approval_rules')->find($id)], 201);
    }

    public function toggleApprovalRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $row = DB::table('core_approval_rules')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        if (! $row) {
            return response()->json(['message' => 'Approval rule not found.'], 404);
        }
        DB::table('core_approval_rules')->where('id', $id)->update(['is_active' => ! ((bool) $row->is_active), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_approval_rules')->find($id)]);
    }

    // ─── Shared Units of Measure (UOM) Master ───────────────────────────
    public function storeUom(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'uom_code' => ['required', 'string', 'max:24'],
            'uom_name' => ['required', 'string', 'max:80'],
            'category' => ['sometimes', Rule::in(['unit', 'weight', 'length', 'area', 'volume', 'time'])],
            'conversion_factor' => ['sometimes', 'numeric', 'min:0.000001'],
        ]);
        $code = strtoupper(trim($v['uom_code']));
        $now = now('UTC');
        DB::table('core_uoms')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId, 'uom_code' => $code],
            [
                'uom_name' => trim($v['uom_name']),
                'category' => $v['category'] ?? 'unit',
                'conversion_factor' => number_format((float) ($v['conversion_factor'] ?? 1), 6, '.', ''),
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['data' => DB::table('core_uoms')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('uom_code', $code)->first()], 201);
    }

    // ─── Enterprise Holiday & Work-Calendar Master ──────────────────────
    public function storeHoliday(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:140'],
            'region' => ['nullable', 'string', 'max:64'],
            'is_recurring' => ['sometimes', 'boolean'],
        ]);
        $id = DB::table('core_holidays')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'holiday_date' => $v['holiday_date'],
            'name' => trim($v['name']),
            'region' => $v['region'] ?? 'HQ',
            'is_recurring' => (bool) ($v['is_recurring'] ?? true),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_holidays')->find($id)], 201);
    }

    public function deleteHoliday(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('core_holidays')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->delete();

        return response()->json(['deleted' => true]);
    }
}
