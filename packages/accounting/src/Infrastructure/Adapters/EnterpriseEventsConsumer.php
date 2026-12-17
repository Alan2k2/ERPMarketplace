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
 * Optional Accounting consumer for Wave 4 & Wave 5 events:
 * - projects.timesheet.approved.v1 -> Debit AR (1100), Credit Sales Revenue (4000)
 * - assets.depreciation.posted.v1  -> Debit Operating/Dep Expense (5000), Credit Accumulated Depreciation (1500)
 * - pos.sale.completed.v1          -> Debit Cash (1000), Credit Sales Revenue (4000)
 */
final class EnterpriseEventsConsumer implements EventConsumer
{
    public function __construct(
        private readonly PostJournal $postJournal,
    ) {}

    public function consumerName(): string
    {
        return 'accounting.enterprise_events_consumer';
    }

    public function handles(): array
    {
        return [
            'projects.timesheet.approved.v1',
            'assets.depreciation.posted.v1',
            'pos.sale.completed.v1',
        ];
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

        [$debitCode, $creditCode, $amount, $description, $reference] = match ($event->type) {
            'projects.timesheet.approved.v1' => [
                '1100',
                '4000',
                (string) ($event->payload['billable_amount'] ?? '0'),
                'Project timesheet billing: '.($event->payload['description'] ?? 'Timesheet'),
                'TS-'.($event->payload['timesheet_id'] ?? $event->eventId),
            ],
            'assets.depreciation.posted.v1' => [
                '5000',
                '1500',
                (string) ($event->payload['depreciation_amount'] ?? '0'),
                'Asset depreciation: '.($event->payload['asset_name'] ?? 'Asset'),
                'DEP-'.($event->payload['asset_tag'] ?? $event->eventId),
            ],
            'pos.sale.completed.v1' => [
                '1000',
                '4000',
                (string) ($event->payload['total_amount'] ?? '0'),
                'POS Retail Sale '.($event->payload['receipt_number'] ?? ''),
                (string) ($event->payload['receipt_number'] ?? $event->eventId),
            ],
            default => [null, null, '0', '', ''],
        };

        if ($debitCode === null || ! is_numeric($amount) || bccomp($amount, '0', 4) <= 0) {
            return;
        }

        $debitAcc = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', $debitCode)
            ->first();

        $creditAcc = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', $creditCode)
            ->first();

        if ($debitAcc === null || $creditAcc === null) {
            return;
        }

        $formatted = number_format((float) $amount, 4, '.', '');

        $this->postJournal->execute(new PostJournalCommand(
            tenantId: $event->tenantId,
            companyId: $event->companyId,
            entryDate: $event->occurredAt->format('Y-m-d'),
            description: $description,
            currency: (string) ($event->payload['currency'] ?? 'USD'),
            lines: [
                new JournalLineInput((int) $debitAcc->id, $formatted, '0.0000', $description),
                new JournalLineInput((int) $creditAcc->id, '0.0000', $formatted, $description),
            ],
            reference: $reference,
            externalIdempotencyKey: "event:{$event->eventId}",
            postedByUserId: isset($event->payload['actor_user_id']) ? (int) $event->payload['actor_user_id'] : null,
            correlationId: $event->correlationId,
        ));
    }
}
