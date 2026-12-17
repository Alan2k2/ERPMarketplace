<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\Contracts;

interface AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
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
    ): void;
}
