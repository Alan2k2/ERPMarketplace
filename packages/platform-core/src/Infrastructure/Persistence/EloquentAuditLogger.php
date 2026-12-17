<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence;

use Illuminate\Support\Carbon;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\AuditEvent;

final class EloquentAuditLogger implements AuditLogger
{
    public function record(
        ?int $tenantId,
        ?int $companyId,
        ?int $actorUserId,
        string $action,
        string $outcome,
        ?string $capability = null,
        ?string $resourceType = null,
        ?string $resourceId = null,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $correlationId = null,
        array $metadata = [],
    ): void {
        AuditEvent::query()->create([
            'tenant_id' => $tenantId,
            'company_id' => $companyId,
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'capability' => $capability,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'outcome' => $outcome,
            'reason' => $reason,
            'ip_address' => $ipAddress,
            'correlation_id' => $correlationId,
            'metadata_json' => $metadata ?: null,
            'occurred_at' => Carbon::now('UTC'),
        ]);
    }
}
