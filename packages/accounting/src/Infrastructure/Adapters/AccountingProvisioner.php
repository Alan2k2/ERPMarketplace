<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Adapters;

use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\PlatformCore\Domain\Contracts\AppProvisioner;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Company;

final class AccountingProvisioner implements AppProvisioner
{
    public function appSlug(): string
    {
        return 'accounting';
    }

    public function provision(int $tenantId, int $companyId, int $actorUserId): array
    {
        $company = Company::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $companyId)
            ->first();

        $currency = $company?->currency ?? 'USD';

        $defaults = [
            ['code' => '1000', 'name' => 'Cash and Bank', 'type' => 'asset'],
            ['code' => '1100', 'name' => 'Accounts Receivable', 'type' => 'asset'],
            ['code' => '1200', 'name' => 'Inventory Asset', 'type' => 'asset'],
            ['code' => '1500', 'name' => 'Accumulated Depreciation', 'type' => 'asset'],
            ['code' => '2000', 'name' => 'Accounts Payable', 'type' => 'liability'],
            ['code' => '3000', 'name' => 'Owner Equity', 'type' => 'equity'],
            ['code' => '4000', 'name' => 'Sales Revenue', 'type' => 'revenue'],
            ['code' => '5000', 'name' => 'Operating Expenses', 'type' => 'expense'],
            ['code' => '5100', 'name' => 'Salaries & Wages Expense', 'type' => 'expense'],
        ];

        $seeded = 0;
        foreach ($defaults as $account) {
            $model = AccountModel::query()->firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'code' => $account['code'],
                ],
                [
                    'name' => $account['name'],
                    'type' => $account['type'],
                    'currency' => $currency,
                    'is_active' => true,
                ]
            );

            if ($model->wasRecentlyCreated) {
                $seeded++;
            }
        }

        return [
            'default_accounts_total' => count($defaults),
            'newly_seeded' => $seeded,
        ];
    }
}
