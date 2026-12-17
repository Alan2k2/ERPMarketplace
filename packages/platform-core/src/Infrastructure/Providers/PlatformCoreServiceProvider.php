<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Persistence\EloquentAuditLogger;
use Nubicus\PlatformCore\Infrastructure\Persistence\EloquentOutbox;
use Nubicus\PlatformCore\Infrastructure\Persistence\EloquentTransactionManager;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;
use Nubicus\PlatformCore\Infrastructure\Registry\ManifestValidator;
use Nubicus\PlatformCore\Infrastructure\Security\IdempotencyGuard;
use Nubicus\PlatformCore\Infrastructure\Security\PermissionChecker;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Nubicus\PlatformCore\Presentation\Http\Middleware\RequireApplicationEntitlement;
use Nubicus\PlatformCore\Presentation\Http\Middleware\RequireDeveloper;
use Nubicus\PlatformCore\Presentation\Http\Middleware\RequirePermission;
use Nubicus\PlatformCore\Presentation\Http\Middleware\RequireSuperAdmin;
use Nubicus\PlatformCore\Presentation\Http\Middleware\ResolveTenantContext;

final class PlatformCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TransactionManager::class, EloquentTransactionManager::class);
        $this->app->singleton(Outbox::class, EloquentOutbox::class);
        $this->app->singleton(AuditLogger::class, EloquentAuditLogger::class);
        $this->app->singleton(TenantContextHolder::class);
        $this->app->singleton(PermissionChecker::class);
        $this->app->singleton(IdempotencyGuard::class);
        $this->app->singleton(ManifestValidator::class);
        $this->app->singleton(AppRegistry::class);
        $this->app->singleton(OutboxDispatcher::class);
    }

    public function boot(Router $router, AppRegistry $registry): void
    {
        // SRA.pdf Page 10: Platform-wide strict Eloquent loading policy
        Model::preventLazyLoading(true);
        Model::preventAccessingMissingAttributes(true);
        Model::preventSilentlyDiscardingAttributes(true);

        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $router->aliasMiddleware('tenant.context', ResolveTenantContext::class);
        $router->aliasMiddleware('app.entitled', RequireApplicationEntitlement::class);
        $router->aliasMiddleware('permission', RequirePermission::class);
        $router->aliasMiddleware('super.admin', RequireSuperAdmin::class);
        $router->aliasMiddleware('dev.access', RequireDeveloper::class);

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
    }
}
