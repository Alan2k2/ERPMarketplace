<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Security;

use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

final class PermissionChecker
{
    /**
     * Evaluate whether the actor in TenantContext holds the given capability.
     */
    public function hasPermission(TenantContext $context, string $permissionKey): bool
    {
        if ($context->isOwner) {
            return true;
        }

        return DB::table('role_grants as rg')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'rg.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('rg.tenant_id', $context->tenantId)
            ->where('rg.user_id', $context->userId)
            ->where('p.key', $permissionKey)
            ->where(function ($q) use ($context): void {
                $q->whereNull('rg.company_id')
                    ->orWhere('rg.company_id', $context->companyId);
            })
            ->where(function ($q) use ($context): void {
                $q->whereNull('rg.branch_id');
                if ($context->branchId !== null) {
                    $q->orWhere('rg.branch_id', $context->branchId);
                }
            })
            ->exists();
    }

    /**
     * Return all granted permission keys for the user in the active tenant & company.
     *
     * @return list<string>
     */
    public function grantedPermissions(TenantContext $context): array
    {
        if ($context->isOwner) {
            return DB::table('permissions')
                ->orderBy('key')
                ->pluck('key')
                ->all();
        }

        return DB::table('role_grants as rg')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'rg.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('rg.tenant_id', $context->tenantId)
            ->where('rg.user_id', $context->userId)
            ->where(function ($q) use ($context): void {
                $q->whereNull('rg.company_id')
                    ->orWhere('rg.company_id', $context->companyId);
            })
            ->distinct()
            ->orderBy('p.key')
            ->pluck('p.key')
            ->all();
    }
}
