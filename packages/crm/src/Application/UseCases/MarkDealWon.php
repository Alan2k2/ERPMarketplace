<?php

declare(strict_types=1);

namespace Nubicus\Crm\Application\UseCases;

use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Nubicus\Crm\Infrastructure\Persistence\Models\DealModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

final class MarkDealWon
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(TenantContext $context, int $dealId): DealModel
    {
        return $this->tx->run(function () use ($context, $dealId): DealModel {
            $deal = DealModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('id', $dealId)
                ->lockForUpdate()
                ->first();

            if ($deal === null) {
                throw new DomainException('Deal not found in the active tenant and company.');
            }

            if ($deal->stage === 'won') {
                return $deal;
            }

            $deal->update([
                'stage' => 'won',
                'won_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                type: 'crm.deal.won.v1',
                schemaVersion: 'v1',
                payload: [
                    'deal_id' => $deal->id,
                    'title' => $deal->title,
                    'amount' => (string) $deal->amount,
                    'currency' => $deal->currency,
                    'actor_user_id' => $context->userId,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $context->correlationId,
            ));

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'crm.deal.win',
                outcome: 'allowed',
                capability: 'crm.deal.manage',
                resourceType: 'crm_deal',
                resourceId: (string) $deal->id,
                correlationId: $context->correlationId,
                metadata: ['amount' => (string) $deal->amount, 'currency' => $deal->currency],
            );

            return $deal->refresh();
        });
    }
}
