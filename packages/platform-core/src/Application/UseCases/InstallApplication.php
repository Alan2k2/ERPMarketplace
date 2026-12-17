<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Application\UseCases;

use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;
use Nubicus\PlatformCore\Infrastructure\Registry\ManifestValidator;
use Throwable;

final class InstallApplication
{
    public function __construct(
        private readonly AppRegistry $registry,
        private readonly ManifestValidator $validator,
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(TenantContext $context, string $appSlug): TenantApplication
    {
        $manifest = $this->registry->getManifest($appSlug);
        if ($manifest === null) {
            throw new DomainException("Application '{$appSlug}' does not exist in the marketplace catalogue.");
        }

        // Validate entitlement
        $entitlement = Entitlement::query()
            ->where('tenant_id', $context->tenantId)
            ->where('app_slug', $appSlug)
            ->where('status', 'active')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', Carbon::now('UTC'));
            })
            ->first();

        if ($entitlement === null) {
            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'app.install',
                outcome: 'denied',
                capability: 'platform.apps.manage',
                resourceType: 'application',
                resourceId: $appSlug,
                reason: 'missing_entitlement',
                correlationId: $context->correlationId,
            );

            throw new DomainException("Tenant is not entitled to install '{$appSlug}'.");
        }

        // Validate dependencies
        foreach ($manifest['requires'] ?? [] as $depSlug => $constraint) {
            $depInstalled = TenantApplication::query()
                ->where('tenant_id', $context->tenantId)
                ->where('app_slug', $depSlug)
                ->where('status', 'active')
                ->first();

            if ($depInstalled === null || ! $this->validator->satisfiesConstraint((string) $depInstalled->installed_version, (string) $constraint)) {
                throw new DomainException("Prerequisite '{$depSlug}' ({$constraint}) must be active before installing '{$appSlug}'.");
            }
        }

        // Lock or create installation record
        $installation = TenantApplication::query()->firstOrCreate(
            ['tenant_id' => $context->tenantId, 'app_slug' => $appSlug],
            ['status' => 'pending']
        );

        if ($installation->status === 'active') {
            return $installation;
        }

        if ($installation->status === 'provisioning') {
            throw new DomainException("Application '{$appSlug}' is already being provisioned.");
        }

        $installation->update([
            'status' => 'provisioning',
            'last_error' => null,
        ]);

        try {
            return $this->tx->run(function () use ($context, $appSlug, $manifest, $installation): TenantApplication {
                $provisioner = $this->registry->getProvisioner($appSlug);
                $stepResult = $provisioner !== null
                    ? $provisioner->provision($context->tenantId, $context->companyId, $context->userId)
                    : ['seeded' => true];

                $installation->update([
                    'installed_version' => $manifest['version'],
                    'status' => 'active',
                    'provisioning_state_json' => $stepResult,
                    'last_error' => null,
                    'installed_at' => $installation->installed_at ?? Carbon::now('UTC'),
                    'disabled_at' => null,
                ]);

                $this->outbox->record(new DomainEvent(
                    eventId: (string) Str::uuid(),
                    tenantId: $context->tenantId,
                    companyId: $context->companyId,
                    type: 'platform.application.activated.v1',
                    schemaVersion: 'v1',
                    payload: [
                        'app_slug' => $appSlug,
                        'version' => $manifest['version'],
                    ],
                    occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                    correlationId: $context->correlationId,
                ));

                $this->audit->record(
                    tenantId: $context->tenantId,
                    companyId: $context->companyId,
                    actorUserId: $context->userId,
                    action: 'app.install',
                    outcome: 'allowed',
                    capability: 'platform.apps.manage',
                    resourceType: 'application',
                    resourceId: $appSlug,
                    correlationId: $context->correlationId,
                    metadata: ['version' => $manifest['version'], 'provisioning' => $stepResult],
                );

                return $installation->refresh();
            });
        } catch (Throwable $e) {
            $installation->update([
                'status' => 'failed',
                'last_error' => $e->getMessage(),
            ]);

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'app.install',
                outcome: 'denied',
                capability: 'platform.apps.manage',
                resourceType: 'application',
                resourceId: $appSlug,
                reason: $e->getMessage(),
                correlationId: $context->correlationId,
            );

            throw $e;
        }
    }
}
