<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Application\UseCases;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Branch;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Company;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Permission;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Role;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\RoleGrant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Subscription;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Tenant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantUser;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class RegisterWorkspace
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly AppRegistry $registry,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<string>  $entitledApps
     * @return array{user: User, tenant: Tenant, company: Company, branch: Branch}
     */
    public function execute(
        string $name,
        string $email,
        string $password,
        string $tenantName,
        string $companyName,
        string $currency = 'USD',
        string $timezone = 'UTC',
        array $entitledApps = ['platform-core', 'accounting', 'crm', 'hrms', 'inventory', 'manufacturing', 'projects', 'assets', 'verticals', 'treasury', 'recruitment', 'ecommerce', 'logistics', 'dms', 'automation', 'legal', 'facility', 'marketing', 'ehs', 'itsm', 'procurement', 'fieldservice', 'qms', 'knowledge', 'iot', 'billing', 'maintenance', 'plm', 'risk', 'travel', 'support', 'construction', 'subcontract', 'printing', 'agency', 'itstudio', 'consultancy', 'healthcare', 'education', 'hospitality', 'realestate'],
    ): array {
        return $this->tx->run(function () use (
            $name,
            $email,
            $password,
            $tenantName,
            $companyName,
            $currency,
            $timezone,
            $entitledApps,
        ): array {
            $this->registry->syncCatalogue();

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            $slugBase = Str::slug($tenantName) ?: 'workspace';
            $slug = $slugBase;
            $counter = 1;
            while (Tenant::query()->where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $tenant = Tenant::query()->create([
                'slug' => $slug,
                'name' => $tenantName,
                'status' => 'active',
                'timezone' => $timezone,
                'currency' => strtoupper($currency),
            ]);

            TenantUser::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'status' => 'active',
                'is_owner' => true,
            ]);

            $company = Company::query()->create([
                'tenant_id' => $tenant->id,
                'code' => 'HQ',
                'name' => $companyName,
                'currency' => strtoupper($currency),
                'fiscal_year_start_month' => 1,
                'status' => 'active',
            ]);

            $branch = Branch::query()->create([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'code' => 'MAIN',
                'name' => 'Head Office',
                'status' => 'active',
            ]);

            $ownerRole = Role::query()->create([
                'tenant_id' => $tenant->id,
                'slug' => 'tenant_owner',
                'name' => 'Tenant Owner',
                'description' => 'Full administrative control of the tenant workspace.',
                'is_system' => true,
            ]);

            $allPermIds = Permission::query()->pluck('id')->all();
            if ($allPermIds !== []) {
                $ownerRole->permissions()->sync($allPermIds);
            }

            RoleGrant::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role_id' => $ownerRole->id,
                'company_id' => null,
                'branch_id' => null,
            ]);

            Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_code' => 'starter_bundle',
                'status' => 'active',
                'starts_at' => Carbon::now('UTC'),
            ]);

            $uniqueApps = array_values(array_unique(array_merge(['platform-core'], $entitledApps)));
            foreach ($uniqueApps as $appSlug) {
                Entitlement::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'app_slug' => $appSlug],
                    ['status' => 'active', 'granted_at' => Carbon::now('UTC')]
                );
            }

            TenantApplication::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'app_slug' => 'platform-core'],
                [
                    'installed_version' => '1.0.0',
                    'status' => 'active',
                    'installed_at' => Carbon::now('UTC'),
                    'provisioning_state_json' => ['seeded' => true],
                ]
            );

            $this->audit->record(
                tenantId: $tenant->id,
                companyId: $company->id,
                actorUserId: $user->id,
                action: 'workspace.registered',
                outcome: 'allowed',
                resourceType: 'tenant',
                resourceId: (string) $tenant->id,
                metadata: ['entitled_apps' => $uniqueApps],
            );

            return [
                'user' => $user,
                'tenant' => $tenant,
                'company' => $company,
                'branch' => $branch,
            ];
        });
    }
}
