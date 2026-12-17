<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Company;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Tenant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantUser;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Symfony\Component\HttpFoundation\Response;

final class ResolveTenantContext
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'error' => 'unauthenticated',
                'message' => 'Authentication is required.',
            ], 401);
        }

        $correlationId = (string) ($request->header('X-Correlation-Id') ?: Str::uuid());

        $requestedTenantId = $request->header('X-Tenant-Id')
            ?? ($request->hasSession() ? $request->session()->get('active_tenant_id') : null);

        $membershipQuery = TenantUser::query()
            ->where('user_id', $user->id)
            ->where('status', 'active');

        if ($requestedTenantId !== null && $requestedTenantId !== '') {
            $membership = (clone $membershipQuery)
                ->where('tenant_id', (int) $requestedTenantId)
                ->first();

            if ($membership === null) {
                $this->audit->record(
                    tenantId: (int) $requestedTenantId,
                    companyId: null,
                    actorUserId: (int) $user->id,
                    action: 'tenant.access',
                    outcome: 'denied',
                    reason: 'not_a_tenant_member',
                    ipAddress: $request->ip(),
                    correlationId: $correlationId,
                );

                return response()->json([
                    'error' => 'forbidden_tenant',
                    'message' => 'You do not have active membership in the requested tenant workspace.',
                ], 403);
            }
        } else {
            $membership = $membershipQuery->orderBy('id')->first();
            if ($membership === null) {
                return response()->json([
                    'error' => 'no_workspace',
                    'message' => 'No active tenant workspace found for this user.',
                ], 403);
            }
        }

        $tenantId = (int) $membership->tenant_id;

        $tenantStatus = Tenant::query()->where('id', $tenantId)->value('status');
        if ($tenantStatus !== 'active' && ! (bool) ($user->is_super_admin ?? false)) {
            return response()->json([
                'error' => 'tenant_suspended',
                'message' => 'This tenant workspace is currently suspended by the Platform Administrator.',
            ], 403);
        }

        $requestedCompanyId = $request->header('X-Company-Id')
            ?? ($request->hasSession() ? $request->session()->get('active_company_id') : null);

        $companyQuery = Company::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active');

        if ($requestedCompanyId !== null && $requestedCompanyId !== '') {
            $company = (clone $companyQuery)
                ->where('id', (int) $requestedCompanyId)
                ->first();

            if ($company === null) {
                $this->audit->record(
                    tenantId: $tenantId,
                    companyId: (int) $requestedCompanyId,
                    actorUserId: (int) $user->id,
                    action: 'company.access',
                    outcome: 'denied',
                    reason: 'company_outside_tenant',
                    ipAddress: $request->ip(),
                    correlationId: $correlationId,
                );

                return response()->json([
                    'error' => 'forbidden_company',
                    'message' => 'Requested company does not belong to the active tenant.',
                ], 403);
            }
        } else {
            $company = $companyQuery->orderBy('id')->first();
            if ($company === null) {
                return response()->json([
                    'error' => 'no_company',
                    'message' => 'No active company configured for this tenant.',
                ], 403);
            }
        }

        $context = new TenantContext(
            tenantId: $tenantId,
            companyId: (int) $company->id,
            userId: (int) $user->id,
            isOwner: (bool) $membership->is_owner,
            correlationId: $correlationId,
        );

        $this->holder->set($context);

        try {
            $response = $next($request);
            $response->headers->set('X-Correlation-Id', $correlationId);

            return $response;
        } finally {
            $this->holder->clear();
        }
    }
}
