<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireDeveloper
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $allowed = $user !== null && ((bool) ($user->is_developer ?? false) || (bool) ($user->is_super_admin ?? false));

        if (! $allowed) {
            return response()->json([
                'error' => 'developer_required',
                'message' => 'This endpoint requires Developer or Super Admin credentials.',
            ], 403);
        }

        return $next($request);
    }
}
