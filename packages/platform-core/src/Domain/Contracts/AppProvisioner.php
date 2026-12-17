<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\Contracts;

interface AppProvisioner
{
    public function appSlug(): string;

    /**
     * Idempotently provision tenant defaults for this application.
     *
     * @return array<string, mixed>
     */
    public function provision(int $tenantId, int $companyId, int $actorUserId): array;
}
