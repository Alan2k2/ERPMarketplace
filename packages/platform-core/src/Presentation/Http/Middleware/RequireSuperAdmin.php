<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Symfony\Component\HttpFoundation\Response;

final class RequireSuperAdmin
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! (bool) ($user->is_super_admin ?? false)) {
            $this->audit->record(
                tenantId: null,
                companyId: null,
                actorUserId: $user?->id,
                action: 'super_admin.access',
                outcome: 'denied',
                capability: 'platform.super_admin',
                reason: 'not_super_admin',
                ipAddress: $request->ip(),
            );

            return response()->json([
                'error' => 'forbidden_super_admin',
                'message' => 'Platform Super Admin privileges are required.',
            ], 403);
        }

        return $next($request);
    }
}
