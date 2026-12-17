<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Application\UseCases;

use DomainException;
use Illuminate\Support\Carbon;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class ManageApplicationLifecycle
{
    public function __construct(
        private readonly AppRegistry $registry,
        private readonly AuditLogger $audit,
    ) {}

    public function disable(TenantContext $context, string $appSlug): TenantApplication
    {
        if ($appSlug === 'platform-core') {
            throw new DomainException('Platform Core cannot be disabled.');
        }

        $installation = TenantApplication::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->firstOrFail();

        $installation->update([
            'status' => 'disabled',
            'disabled_at' => Carbon::now('UTC'),
        ]);

        $this->audit->record(
            tenantId: $context->tenantId,
            companyId: $context->companyId,
            actorUserId: $context->userId,
            action: 'app.disable',
            outcome: 'allowed',
            capability: 'platform.apps.manage',
            resourceType: 'application',
            resourceId: $appSlug,
            correlationId: $context->correlationId,
        );

        return $installation->refresh();
    }

    public function activate(TenantContext $context, string $appSlug): TenantApplication
    {
        $entitled = Entitlement::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->where('status', 'active')
            ->exists();

        if (! $entitled) {
            throw new DomainException("Tenant is not entitled to activate '{$appSlug}'.");
        }

        $installation = TenantApplication::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->firstOrFail();

        $installation->update([
            'status' => 'active',
            'disabled_at' => null,
            'last_error' => null,
        ]);

        $this->audit->record(
            tenantId: $context->tenantId,
            companyId: $context->companyId,
            actorUserId: $context->userId,
            action: 'app.activate',
            outcome: 'allowed',
            capability: 'platform.apps.manage',
            resourceType: 'application',
            resourceId: $appSlug,
            correlationId: $context->correlationId,
        );

        return $installation->refresh();
    }

    public function uninstall(TenantContext $context, string $appSlug): TenantApplication
    {
        if ($appSlug === 'platform-core') {
            throw new DomainException('Platform Core cannot be uninstalled.');
        }

        // Check active dependents before uninstalling (Page 4 requirement)
        $activeApps = TenantApplication::query()
            ->where('tenant_id', $context->tenantId)
            ->where('status', 'active')
            ->pluck('app_slug')
            ->all();

        foreach ($activeApps as $otherSlug) {
            if ($otherSlug === $appSlug) {
                continue;
            }
            $otherManifest = $this->registry->getManifest($otherSlug);
            $requires = array_keys($otherManifest['requires'] ?? []);
            if (in_array($appSlug, $requires, true)) {
                throw new DomainException("Cannot uninstall '{$appSlug}' while dependent application '{$otherSlug}' is active.");
            }
        }

        $installation = TenantApplication::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->firstOrFail();

        // Preserve tenant business data by default (Page 4 requirement)
        $installation->update([
            'status' => 'uninstalled',
            'disabled_at' => Carbon::now('UTC'),
        ]);

        $this->audit->record(
            tenantId: $context->tenantId,
            companyId: $context->companyId,
            actorUserId: $context->userId,
            action: 'app.uninstall',
            outcome: 'allowed',
            capability: 'platform.apps.manage',
            resourceType: 'application',
            resourceId: $appSlug,
            correlationId: $context->correlationId,
            metadata: ['data_preserved' => true],
        );

        return $installation->refresh();
    }
}
