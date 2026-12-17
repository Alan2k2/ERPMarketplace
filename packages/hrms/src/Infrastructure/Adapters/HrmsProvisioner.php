<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Adapters;

use Nubicus\PlatformCore\Domain\Contracts\AppProvisioner;

final class HrmsProvisioner implements AppProvisioner
{
    public function appSlug(): string
    {
        return 'hrms';
    }

    public function provision(int $tenantId, int $companyId, int $actorUserId): array
    {
        return [
            'leave_types' => ['annual', 'sick', 'unpaid'],
            'seeded' => true,
        ];
    }
}
