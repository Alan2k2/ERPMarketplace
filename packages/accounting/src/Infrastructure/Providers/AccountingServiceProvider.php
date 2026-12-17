<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Nubicus\Accounting\Application\Queries\JournalList;
use Nubicus\Accounting\Application\Queries\TrialBalanceQuery;
use Nubicus\Accounting\Domain\Ports\JournalRepository;
use Nubicus\Accounting\Infrastructure\Adapters\AccountingProvisioner;
use Nubicus\Accounting\Infrastructure\Adapters\CrmDealWonConsumer;
use Nubicus\Accounting\Infrastructure\Adapters\EnterpriseEventsConsumer;
use Nubicus\Accounting\Infrastructure\Adapters\GoodsReceivedConsumer;
use Nubicus\Accounting\Infrastructure\Adapters\PayrollRunApprovedConsumer;
use Nubicus\Accounting\Infrastructure\Persistence\EloquentJournalRepository;
use Nubicus\Accounting\Infrastructure\Queries\EloquentJournalList;
use Nubicus\Accounting\Infrastructure\Queries\EloquentTrialBalanceQuery;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class AccountingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(JournalRepository::class, EloquentJournalRepository::class);
        $this->app->bind(JournalList::class, EloquentJournalList::class);
        $this->app->bind(TrialBalanceQuery::class, EloquentTrialBalanceQuery::class);
    }

    public function boot(
        AppRegistry $registry,
        OutboxDispatcher $dispatcher,
        AccountingProvisioner $provisioner,
        CrmDealWonConsumer $crmDealWonConsumer,
        PayrollRunApprovedConsumer $payrollConsumer,
        GoodsReceivedConsumer $goodsReceivedConsumer,
        EnterpriseEventsConsumer $enterpriseEventsConsumer,
    ): void {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../../routes/api.php');

        $registry->registerManifestFile(__DIR__.'/../../../manifest.json');
        $registry->registerProvisioner($provisioner);
        $dispatcher->registerConsumer($crmDealWonConsumer);
        $dispatcher->registerConsumer($payrollConsumer);
        $dispatcher->registerConsumer($goodsReceivedConsumer);
        $dispatcher->registerConsumer($enterpriseEventsConsumer);
    }
}
