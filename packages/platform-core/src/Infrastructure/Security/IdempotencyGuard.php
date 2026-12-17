<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Security;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\IdempotencyKey;

final class IdempotencyGuard
{
    /**
     * Execute an operation with idempotency protection scoped by tenant, actor, action, and key.
     * Rejects reuse with a different payload (HTTP 409 Conflict).
     *
     * @param  array<string, mixed>  $payload
     * @param  callable(): array{status: int, body: array<string, mixed>}  $operation
     */
    public function execute(
        int $tenantId,
        int $actorUserId,
        string $action,
        ?string $key,
        array $payload,
        callable $operation,
        int $ttlHours = 24,
    ): JsonResponse {
        if ($key === null || trim($key) === '') {
            $result = $operation();

            return response()->json($result['body'], $result['status']);
        }

        $requestHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        $existing = IdempotencyKey::query()
            ->where('tenant_id', $tenantId)
            ->where('actor_user_id', $actorUserId)
            ->where('action', $action)
            ->where('idempotency_key', $key)
            ->where('expires_at', '>', Carbon::now('UTC'))
            ->first();

        if ($existing !== null) {
            if (! hash_equals($existing->request_hash, $requestHash)) {
                return response()->json([
                    'error' => 'idempotency_conflict',
                    'message' => 'Idempotency-Key was already used with a different request payload.',
                ], 409);
            }

            return response()->json($existing->response_body_json, $existing->response_status)
                ->header('X-Idempotency-Replayed', 'true');
        }

        $result = $operation();

        IdempotencyKey::query()->updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'actor_user_id' => $actorUserId,
                'action' => $action,
                'idempotency_key' => $key,
            ],
            [
                'request_hash' => $requestHash,
                'response_status' => $result['status'],
                'response_body_json' => $result['body'],
                'expires_at' => Carbon::now('UTC')->addHours($ttlHours),
            ]
        );

        return response()->json($result['body'], $result['status']);
    }
}
