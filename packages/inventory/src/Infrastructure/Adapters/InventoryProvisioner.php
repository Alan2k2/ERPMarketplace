<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Adapters;

use Nubicus\Inventory\Infrastructure\Persistence\Models\BinModel;
use Nubicus\PlatformCore\Domain\Contracts\AppProvisioner;

final class InventoryProvisioner implements AppProvisioner
{
    public function appSlug(): string
    {
        return 'inventory';
    }

    public function provision(int $tenantId, int $companyId, int $actorUserId): array
    {
        $bin = BinModel::query()->firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'code' => 'WH-MAIN',
            ],
            [
                'name' => 'Main Warehouse',
                'is_active' => true,
            ]
        );

        return [
            'default_bin_code' => $bin->code,
            'newly_seeded' => $bin->wasRecentlyCreated,
        ];
    }
}
