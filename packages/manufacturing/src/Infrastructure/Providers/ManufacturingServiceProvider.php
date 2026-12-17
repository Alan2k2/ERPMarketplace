<?php

declare(strict_types=1);

namespace Nubicus\Manufacturing\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class ManufacturingServiceProvider extends ServiceProvider
{
    public function boot(AppRegistry $registry): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
    }
}
