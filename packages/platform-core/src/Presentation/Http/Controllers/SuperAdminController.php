<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Application\UseCases\RegisterWorkspace;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\AuditEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\OutboxEventModel;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Tenant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantUser;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class SuperAdminController
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OutboxDispatcher $dispatcher,
        private readonly AppRegistry $registry,
        private readonly RegisterWorkspace $registerWorkspace,
    ) {}

    public function overview(): JsonResponse
    {
        $tenants = DB::table('tenants as t')
            ->select([
                't.id', 't.slug', 't.name', 't.status', 't.currency', 't.timezone', 't.created_at',
                DB::raw('(SELECT COUNT(*) FROM tenant_users tu WHERE tu.tenant_id = t.id) as users_count'),
                DB::raw("(SELECT COUNT(*) FROM tenant_applications ta WHERE ta.tenant_id = t.id AND ta.status = 'active') as active_apps_count"),
                DB::raw('(SELECT COUNT(*) FROM entitlements e WHERE e.tenant_id = t.id AND e.status = \'active\') as entitlements_count'),
            ])
            ->orderByDesc('t.id')
            ->get();

        $users = DB::table('users')
            ->select(['id', 'name', 'email', 'is_super_admin', 'created_at'])
            ->orderByDesc('id')
            ->get();

        $audit = AuditEvent::query()
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $outbox = OutboxEventModel::query()
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $supportMessages = DB::table('support_messages')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $announcements = DB::table('platform_announcements')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return response()->json([
            'metrics' => [
                'total_tenants' => $tenants->count(),
                'active_tenants' => $tenants->where('status', 'active')->count(),
                'suspended_tenants' => $tenants->where('status', 'suspended')->count(),
                'total_users' => $users->count(),
                'super_admins' => $users->where('is_super_admin', 1)->count(),
                'total_installed_apps' => DB::table('tenant_applications')->where('status', 'active')->count(),
                'pending_outbox' => DB::table('outbox_events')->whereIn('status', ['pending', 'failed'])->count(),
                'dead_letter_outbox' => DB::table('outbox_events')->where('status', 'dead_letter')->count(),
                'total_audit_events' => DB::table('audit_events')->count(),
                'denied_audit_events' => DB::table('audit_events')->where('outcome', 'denied')->count(),
                'open_support_messages' => DB::table('support_messages')->where('status', 'open')->count(),
            ],
            'system_health' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'db_driver' => DB::connection()->getDriverName(),
                'registered_packages' => count($this->registry->allManifests()),
                'active_tokens' => DB::table('personal_access_tokens')->count(),
            ],
            'tenants' => $tenants,
            'users' => $users,
            'audit_events' => $audit,
            'outbox_events' => $outbox,
            'support_messages' => $supportMessages,
            'announcements' => $announcements,
        ]);
    }

    public function createTenant(Request $request): JsonResponse
    {
        $v = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
            'tenant_name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $res = $this->registerWorkspace->execute(
            name: $v['owner_name'],
            email: $v['owner_email'],
            password: $v['owner_password'],
            tenantName: $v['tenant_name'],
            companyName: $v['company_name'],
            currency: $v['currency'] ?? 'USD',
        );

        $this->audit->record(
            tenantId: $res['tenant']->id,
            companyId: $res['company']->id,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.tenant.provisioned',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'tenant',
            resourceId: (string) $res['tenant']->id,
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $res['tenant']], 201);
    }

    public function revokeUserSessions(Request $request, int $id): JsonResponse
    {
        $target = User::query()->findOrFail($id);
        $deleted = DB::table('personal_access_tokens')
            ->where('tokenable_id', $target->id)
            ->delete();

        $this->audit->record(
            tenantId: null,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.user.revoke_sessions',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'user',
            resourceId: (string) $target->id,
            ipAddress: $request->ip(),
            metadata: ['tokens_revoked' => $deleted],
        );

        return response()->json(['status' => 'revoked', 'tokens_revoked' => $deleted]);
    }

    public function resetUserPassword(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['new_password' => ['required', 'string', 'min:8', 'max:128']]);
        $target = User::query()->findOrFail($id);
        $target->update(['password' => Hash::make($v['new_password'])]);
        DB::table('personal_access_tokens')->where('tokenable_id', $target->id)->delete();

        $this->audit->record(
            tenantId: null,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.user.password_reset',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'user',
            resourceId: (string) $target->id,
            ipAddress: $request->ip(),
        );

        return response()->json(['status' => 'password_reset']);
    }

    public function storeAnnouncement(Request $request): JsonResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:500'],
            'severity' => ['sometimes', Rule::in(['info', 'warning', 'critical'])],
        ]);

        $id = DB::table('platform_announcements')->insertGetId([
            'title' => $v['title'],
            'message' => $v['message'],
            'severity' => $v['severity'] ?? 'info',
            'is_active' => true,
            'created_by_user_id' => (int) $request->user()->id,
            'created_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);

        return response()->json(['data' => DB::table('platform_announcements')->find($id)], 201);
    }

    public function toggleAnnouncement(int $id): JsonResponse
    {
        $row = DB::table('platform_announcements')->where('id', $id)->first();
        if ($row === null) {
            return response()->json(['error' => 'not_found'], 404);
        }
        $next = ! (bool) $row->is_active;
        DB::table('platform_announcements')->where('id', $id)->update(['is_active' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['id' => $id, 'is_active' => $next]);
    }

    public function retryDeadLetterOutbox(Request $request): JsonResponse
    {
        $reset = DB::table('outbox_events')
            ->whereIn('status', ['failed', 'dead_letter'])
            ->update(['status' => 'pending', 'attempts' => 0, 'last_error' => null, 'updated_at' => now('UTC')]);

        $stats = $this->dispatcher->dispatchPending(null, 200);

        return response()->json(['reset_count' => $reset, 'stats' => $stats]);
    }

    public function submitSuspensionAppeal(Request $request): JsonResponse
    {
        $v = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'name' => ['nullable', 'string', 'max:120'],
            'tenant_id' => ['nullable', 'integer'],
            'tenant_name' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $id = DB::table('support_messages')->insertGetId([
            'tenant_id' => $v['tenant_id'] ?? null,
            'tenant_name' => $v['tenant_name'] ?? null,
            'sender_email' => $v['email'],
            'sender_name' => $v['name'] ?? null,
            'subject' => 'Suspended Account Appeal',
            'message' => $v['message'],
            'status' => 'open',
            'created_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);

        $this->audit->record(
            tenantId: isset($v['tenant_id']) ? (int) $v['tenant_id'] : null,
            companyId: null,
            actorUserId: null,
            action: 'support.suspension_appeal',
            outcome: 'allowed',
            resourceType: 'support_message',
            resourceId: (string) $id,
            ipAddress: $request->ip(),
            metadata: ['sender_email' => $v['email']],
        );

        return response()->json([
            'status' => 'received',
            'message_id' => $id,
        ], 201);
    }

    public function resolveSupportMessage(Request $request, int $id): JsonResponse
    {
        $reactivate = $request->boolean('reactivate_tenant', false);
        $msg = DB::table('support_messages')->where('id', $id)->first();

        if ($msg === null) {
            return response()->json(['error' => 'not_found', 'message' => 'Support message not found.'], 404);
        }

        DB::table('support_messages')->where('id', $id)->update([
            'status' => 'resolved',
            'resolved_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);

        if ($reactivate && $msg->tenant_id !== null) {
            Tenant::query()->where('id', $msg->tenant_id)->update(['status' => 'active']);
        }

        $this->audit->record(
            tenantId: $msg->tenant_id !== null ? (int) $msg->tenant_id : null,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.support.resolve',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'support_message',
            resourceId: (string) $id,
            reason: $reactivate ? 'resolved_and_reactivated' : 'resolved',
            ipAddress: $request->ip(),
        );

        return response()->json(['status' => 'resolved', 'reactivated_tenant' => $reactivate]);
    }

    public function setTenantStatus(Request $request, int $id): JsonResponse
    {
        $v = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $tenant = Tenant::query()->findOrFail($id);
        $tenant->update(['status' => $v['status']]);

        $this->audit->record(
            tenantId: $tenant->id,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.tenant.status',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'tenant',
            resourceId: (string) $tenant->id,
            reason: $v['reason'] ?? "Changed to {$v['status']}",
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $tenant->refresh()]);
    }

    public function entitleAllApps(Request $request, int $id): JsonResponse
    {
        $tenant = Tenant::query()->findOrFail($id);
        $slugs = array_keys($this->registry->allManifests());

        foreach ($slugs as $slug) {
            Entitlement::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'app_slug' => $slug],
                ['status' => 'active', 'granted_at' => Carbon::now('UTC'), 'expires_at' => null]
            );
        }

        $this->audit->record(
            tenantId: $tenant->id,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.tenant.entitle_all',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'tenant',
            resourceId: (string) $tenant->id,
            ipAddress: $request->ip(),
            metadata: ['apps_count' => count($slugs)],
        );

        return response()->json(['status' => 'entitled', 'apps_count' => count($slugs)]);
    }

    public function toggleSuperAdmin(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        if ((int) $actor->id === $id) {
            return response()->json(['error' => 'cannot_self_demote', 'message' => 'You cannot revoke your own Super Admin access.'], 422);
        }

        $target = User::query()->findOrFail($id);
        $next = ! (bool) ($target->is_super_admin ?? false);
        DB::table('users')->where('id', $target->id)->update(['is_super_admin' => $next, 'updated_at' => now('UTC')]);

        $this->audit->record(
            tenantId: null,
            companyId: null,
            actorUserId: (int) $actor->id,
            action: 'super_admin.user.privilege_change',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'user',
            resourceId: (string) $target->id,
            reason: $next ? 'granted_super_admin' : 'revoked_super_admin',
            ipAddress: $request->ip(),
        );

        return response()->json(['user_id' => $target->id, 'is_super_admin' => $next]);
    }

    /**
     * SRA.pdf Page 14: Audited just-in-time support access into any tenant workspace.
     */
    public function grantSupportAccess(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $tenant = Tenant::query()->findOrFail($id);

        TenantUser::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $actor->id],
            ['status' => 'active', 'is_owner' => true]
        );

        $this->audit->record(
            tenantId: $tenant->id,
            companyId: null,
            actorUserId: (int) $actor->id,
            action: 'super_admin.support_access',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            resourceType: 'tenant',
            resourceId: (string) $tenant->id,
            reason: 'platform_owner_audited_support',
            ipAddress: $request->ip(),
        );

        return response()->json([
            'tenant' => [
                'id' => $tenant->id,
                'slug' => $tenant->slug,
                'name' => $tenant->name,
                'is_owner' => true,
            ],
        ]);
    }

    public function dispatchAllOutbox(Request $request): JsonResponse
    {
        $stats = $this->dispatcher->dispatchPending(null, 200);

        $this->audit->record(
            tenantId: null,
            companyId: null,
            actorUserId: (int) $request->user()->id,
            action: 'super_admin.outbox.dispatch_all',
            outcome: 'allowed',
            capability: 'platform.super_admin',
            ipAddress: $request->ip(),
            metadata: $stats,
        );

        return response()->json(['status' => 'dispatched', 'stats' => $stats]);
    }

    public function governance(): JsonResponse
    {
        $plans = Schema::hasTable('sa_tenant_plans')
            ? DB::table('sa_tenant_plans as p')
                ->leftJoin('tenants as t', 't.id', '=', 'p.tenant_id')
                ->select('p.*', 't.name as tenant_name', 't.slug as tenant_slug')
                ->orderByDesc('p.monthly_price')
                ->get()
            : collect();

        $flags = Schema::hasTable('sa_feature_flags')
            ? DB::table('sa_feature_flags')->orderBy('flag_key')->get()
            : collect();

        $rules = Schema::hasTable('sa_security_rules')
            ? DB::table('sa_security_rules')->orderByDesc('id')->get()
            : collect();

        return response()->json([
            'tenant_plans' => $plans,
            'total_mrr' => round((float) $plans->where('billing_status', 'active')->sum('monthly_price'), 2),
            'feature_flags' => $flags,
            'security_rules' => $rules,
        ]);
    }

    public function upsertTenantPlan(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tenant_id' => ['required', 'integer'],
            'plan_tier' => ['required', 'string', 'max:40'],
            'max_users' => ['required', 'integer', 'min:1'],
            'max_apps' => ['required', 'integer', 'min:1'],
            'storage_gb' => ['sometimes', 'integer', 'min:1'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'billing_status' => ['sometimes', Rule::in(['active', 'trial', 'past_due'])],
        ]);
        $now = now('UTC');
        DB::table('sa_tenant_plans')->updateOrInsert(
            ['tenant_id' => (int) $v['tenant_id']],
            [
                'plan_tier' => $v['plan_tier'],
                'max_users' => (int) $v['max_users'],
                'max_apps' => (int) $v['max_apps'],
                'storage_gb' => (int) ($v['storage_gb'] ?? 100),
                'monthly_price' => number_format((float) $v['monthly_price'], 2, '.', ''),
                'billing_status' => $v['billing_status'] ?? 'active',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['data' => DB::table('sa_tenant_plans')->where('tenant_id', (int) $v['tenant_id'])->first()], 201);
    }

    public function upsertFeatureFlag(Request $request): JsonResponse
    {
        $v = $request->validate([
            'flag_key' => ['required', 'string', 'max:80'],
            'label' => ['required', 'string', 'max:140'],
            'is_enabled' => ['sometimes', 'boolean'],
            'rollout_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);
        $key = strtolower(trim($v['flag_key']));
        $now = now('UTC');
        DB::table('sa_feature_flags')->updateOrInsert(
            ['flag_key' => $key],
            [
                'label' => trim($v['label']),
                'is_enabled' => (bool) ($v['is_enabled'] ?? true),
                'rollout_pct' => (int) ($v['rollout_pct'] ?? 100),
                'description' => $v['description'] ?? null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['data' => DB::table('sa_feature_flags')->where('flag_key', $key)->first()], 201);
    }

    public function toggleFeatureFlag(int $id): JsonResponse
    {
        $row = DB::table('sa_feature_flags')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['message' => 'Feature flag not found.'], 404);
        }
        DB::table('sa_feature_flags')->where('id', $id)->update(['is_enabled' => ! ((bool) $row->is_enabled), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('sa_feature_flags')->find($id)]);
    }

    public function storeSecurityRule(Request $request): JsonResponse
    {
        $v = $request->validate([
            'rule_type' => ['required', Rule::in(['block_ip', 'allow_ip', 'rate_limit'])],
            'target_value' => ['required', 'string', 'max:160'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $id = DB::table('sa_security_rules')->insertGetId([
            'rule_type' => $v['rule_type'],
            'target_value' => trim($v['target_value']),
            'reason' => $v['reason'] ?? null,
            'is_active' => true,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('sa_security_rules')->find($id)], 201);
    }

    public function toggleSecurityRule(int $id): JsonResponse
    {
        $row = DB::table('sa_security_rules')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['message' => 'Security rule not found.'], 404);
        }
        DB::table('sa_security_rules')->where('id', $id)->update(['is_active' => ! ((bool) $row->is_active), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('sa_security_rules')->find($id)]);
    }

    public function deleteSecurityRule(int $id): JsonResponse
    {
        DB::table('sa_security_rules')->where('id', $id)->delete();

        return response()->json(['deleted' => true]);
    }
}
