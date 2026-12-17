<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Nubicus\PlatformCore\Application\UseCases\RegisterWorkspace;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantUser;

final class AuthController
{
    public function __construct(
        private readonly RegisterWorkspace $registerWorkspace,
        private readonly AuditLogger $audit,
    ) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'tenant_name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'entitled_apps' => ['sometimes', 'array'],
            'entitled_apps.*' => ['string', 'max:64'],
        ]);

        $result = $this->registerWorkspace->execute(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            tenantName: $validated['tenant_name'],
            companyName: $validated['company_name'],
            currency: $validated['currency'] ?? 'USD',
            timezone: $validated['timezone'] ?? 'UTC',
            entitledApps: $validated['entitled_apps'] ?? ['platform-core', 'accounting', 'crm', 'hrms', 'inventory', 'manufacturing', 'projects', 'assets', 'verticals', 'treasury', 'recruitment', 'ecommerce', 'logistics', 'dms', 'automation', 'legal', 'facility', 'marketing', 'ehs', 'itsm', 'procurement', 'fieldservice', 'qms', 'knowledge', 'iot', 'billing', 'maintenance', 'plm', 'risk', 'travel', 'support', 'construction', 'subcontract', 'printing', 'agency', 'itstudio', 'consultancy', 'healthcare', 'education', 'hospitality', 'realestate'],
        );

        /** @var User $user */
        $user = $result['user'];

        if ($request->hasSession()) {
            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('active_tenant_id', $result['tenant']->id);
            $request->session()->put('active_company_id', $result['company']->id);
        }

        $token = $user->createToken('spa-session')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_super_admin' => (bool) ($user->is_super_admin ?? false),
                'is_developer' => (bool) ($user->is_developer ?? false),
            ],
            'tenant' => [
                'id' => $result['tenant']->id,
                'slug' => $result['tenant']->slug,
                'name' => $result['tenant']->name,
            ],
            'company' => [
                'id' => $result['company']->id,
                'code' => $result['company']->code,
                'name' => $result['company']->name,
                'currency' => $result['company']->currency,
            ],
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        /** @var User|null $user */
        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null || ! Hash::check($validated['password'], (string) $user->password)) {
            $this->audit->record(
                tenantId: null,
                companyId: null,
                actorUserId: $user?->id,
                action: 'auth.login',
                outcome: 'denied',
                reason: 'invalid_credentials',
                ipAddress: $request->ip(),
            );

            return response()->json([
                'error' => 'invalid_credentials',
                'message' => 'The provided credentials are incorrect.',
            ], 401);
        }

        $memberships = TenantUser::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['tenant' => fn ($q) => $q->select(['id', 'slug', 'name', 'status', 'currency', 'timezone'])])
            ->get();

        // Block login for non-super-admins if all their workspaces are suspended
        if (! (bool) ($user->is_super_admin ?? false) && $memberships->isNotEmpty()) {
            $activeMemberships = $memberships->filter(fn (TenantUser $m) => $m->tenant?->status === 'active');
            if ($activeMemberships->isEmpty()) {
                $suspendedTenant = $memberships->first()?->tenant;
                $this->audit->record(
                    tenantId: $suspendedTenant?->id,
                    companyId: null,
                    actorUserId: (int) $user->id,
                    action: 'auth.login',
                    outcome: 'denied',
                    reason: 'account_suspended',
                    ipAddress: $request->ip(),
                );

                return response()->json([
                    'error' => 'account_suspended',
                    'message' => 'Super Admin has suspended your account. Please contact the administrator.',
                    'tenant_id' => $suspendedTenant?->id,
                    'tenant_name' => $suspendedTenant?->name,
                    'email' => $user->email,
                    'name' => $user->name,
                ], 403);
            }
            $memberships = $activeMemberships->values();
        }

        if ($request->hasSession()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $firstTenantId = $memberships->first()?->tenant_id;
        if ($request->hasSession() && $firstTenantId !== null) {
            $request->session()->put('active_tenant_id', $firstTenantId);
        }

        $token = $user->createToken('spa-session')->plainTextToken;

        $this->audit->record(
            tenantId: $firstTenantId,
            companyId: null,
            actorUserId: (int) $user->id,
            action: 'auth.login',
            outcome: 'allowed',
            ipAddress: $request->ip(),
        );

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_super_admin' => (bool) ($user->is_super_admin ?? false),
                'is_developer' => (bool) ($user->is_developer ?? false),
            ],
            'tenants' => $memberships->map(fn (TenantUser $m) => [
                'id' => $m->tenant?->id,
                'slug' => $m->tenant?->slug,
                'name' => $m->tenant?->name,
                'is_owner' => $m->is_owner,
            ])->values(),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $user->currentAccessToken()?->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['status' => 'logged_out']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $memberships = TenantUser::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['tenant' => fn ($q) => $q->select(['id', 'slug', 'name', 'currency', 'timezone'])])
            ->get();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_super_admin' => (bool) ($user->is_super_admin ?? false),
                'is_developer' => (bool) ($user->is_developer ?? false),
            ],
            'tenants' => $memberships->map(fn (TenantUser $m) => [
                'id' => $m->tenant?->id,
                'slug' => $m->tenant?->slug,
                'name' => $m->tenant?->name,
                'currency' => $m->tenant?->currency,
                'is_owner' => $m->is_owner,
            ])->values(),
        ]);
    }
}
