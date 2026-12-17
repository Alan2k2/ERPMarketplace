<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Adapters;

use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\PlatformCore\Domain\Contracts\EventConsumer;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;

/**
 * Optional cross-product integration consumer (SRA.pdf Page 21):
 * Listens for crm.deal.won.v1 and posts a balanced Accounts Receivable / Sales Revenue journal
 * ONLY if Accounting is entitled and active for the tenant.
 */
final class CrmDealWonConsumer implements EventConsumer
{
    public function __construct(
        private readonly PostJournal $postJournal,
    ) {}

    public function consumerName(): string
    {
        return 'accounting.crm_deal_won_consumer';
    }

    public function handles(): array
    {
        return ['crm.deal.won.v1'];
    }

    public function handle(DomainEvent $event): void
    {
        $isEntitled = Entitlement::query()
            ->where('tenant_id', $event->tenantId)
            ->where('app_slug', 'accounting')
            ->where('status', 'active')
            ->exists();

        $isActive = TenantApplication::query()
            ->where('tenant_id', $event->tenantId)
            ->where('app_slug', 'accounting')
            ->where('status', 'active')
            ->exists();

        if (! $isEntitled || ! $isActive || $event->companyId === null) {
            return;
        }

        $amount = (string) ($event->payload['amount'] ?? '0');
        if (! is_numeric($amount) || bccomp($amount, '0', 4) <= 0) {
            return;
        }

        $arAccount = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '1100')
            ->first();

        $revenueAccount = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '4000')
            ->first();

        if ($arAccount === null || $revenueAccount === null) {
            return;
        }

        $dealId = $event->payload['deal_id'] ?? $event->eventId;
        $title = (string) ($event->payload['title'] ?? 'CRM Deal');
        $currency = (string) ($event->payload['currency'] ?? 'USD');

        $this->postJournal->execute(new PostJournalCommand(
            tenantId: $event->tenantId,
            companyId: $event->companyId,
            entryDate: $event->occurredAt->format('Y-m-d'),
            description: "Auto-posted revenue from CRM Deal: {$title}",
            currency: $currency,
            lines: [
                new JournalLineInput(
                    accountId: (int) $arAccount->id,
                    debit: number_format((float) $amount, 4, '.', ''),
                    credit: '0.0000',
                    description: "Receivable for deal #{$dealId}",
                ),
                new JournalLineInput(
                    accountId: (int) $revenueAccount->id,
                    debit: '0.0000',
                    credit: number_format((float) $amount, 4, '.', ''),
                    description: "Sales revenue for deal #{$dealId}",
                ),
            ],
            reference: "CRM-DEAL-{$dealId}",
            externalIdempotencyKey: "event:{$event->eventId}",
            postedByUserId: isset($event->payload['actor_user_id']) ? (int) $event->payload['actor_user_id'] : null,
            correlationId: $event->correlationId,
        ));
    }
}
