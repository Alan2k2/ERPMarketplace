<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Symfony\Component\HttpFoundation\Response;

final class RequireApplicationEntitlement
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next, string $appSlug): Response
    {
        $context = $this->holder->get();

        $entitled = Entitlement::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->where('status', 'active')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', Carbon::now('UTC'));
            })
            ->exists();

        if (! $entitled) {
            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'app.access',
                outcome: 'denied',
                resourceType: 'application',
                resourceId: $appSlug,
                reason: 'app_not_entitled',
                ipAddress: $request->ip(),
                correlationId: $context->correlationId,
            );

            return response()->json([
                'error' => 'app_not_entitled',
                'message' => "Application '{$appSlug}' is not entitled for this tenant.",
            ], 403);
        }

        $active = TenantApplication::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->where('status', 'active')
            ->exists();

        if (! $active) {
            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'app.access',
                outcome: 'denied',
                resourceType: 'application',
                resourceId: $appSlug,
                reason: 'app_not_active',
                ipAddress: $request->ip(),
                correlationId: $context->correlationId,
            );

            return response()->json([
                'error' => 'app_not_active',
                'message' => "Application '{$appSlug}' is not installed or is currently disabled.",
            ], 403);
        }

        return $next($request);
    }
}
