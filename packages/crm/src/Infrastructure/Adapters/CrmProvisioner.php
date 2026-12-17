<?php

declare(strict_types=1);

namespace Nubicus\Crm\Infrastructure\Adapters;

use Nubicus\PlatformCore\Domain\Contracts\AppProvisioner;

final class CrmProvisioner implements AppProvisioner
{
    public function appSlug(): string
    {
        return 'crm';
    }

    public function provision(int $tenantId, int $companyId, int $actorUserId): array
    {
        return [
            'pipeline_stages' => ['prospecting', 'proposal', 'negotiation', 'won', 'lost'],
            'seeded' => true,
        ];
    }
}
