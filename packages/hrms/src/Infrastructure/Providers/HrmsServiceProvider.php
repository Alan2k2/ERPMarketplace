<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Nubicus\Hrms\Infrastructure\Adapters\HrmsProvisioner;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class HrmsServiceProvider extends ServiceProvider
{
    public function boot(AppRegistry $registry, HrmsProvisioner $provisioner): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
        $registry->registerProvisioner($provisioner);
    }
}
