<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Nubicus\Inventory\Infrastructure\Adapters\InventoryProvisioner;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class InventoryServiceProvider extends ServiceProvider
{
    public function boot(AppRegistry $registry, InventoryProvisioner $provisioner): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
        $registry->registerProvisioner($provisioner);
    }
}
