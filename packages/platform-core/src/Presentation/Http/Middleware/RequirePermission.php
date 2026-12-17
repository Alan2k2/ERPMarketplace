<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Security\PermissionChecker;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Symfony\Component\HttpFoundation\Response;

final class RequirePermission
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly PermissionChecker $checker,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next, string $permissionKey): Response
    {
        $context = $this->holder->get();

        if (! $this->checker->hasPermission($context, $permissionKey)) {
            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'permission.check',
                outcome: 'denied',
                capability: $permissionKey,
                reason: 'insufficient_permission',
                ipAddress: $request->ip(),
                correlationId: $context->correlationId,
            );

            return response()->json([
                'error' => 'forbidden_permission',
                'message' => "Missing required capability: {$permissionKey}",
            ], 403);
        }

        return $next($request);
    }
}
