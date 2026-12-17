<?php

declare(strict_types=1);

namespace Nubicus\Crm\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Nubicus\Crm\Infrastructure\Adapters\CrmProvisioner;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class CrmServiceProvider extends ServiceProvider
{
    public function boot(AppRegistry $registry, CrmProvisioner $provisioner): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
        $registry->registerProvisioner($provisioner);
    }
}
