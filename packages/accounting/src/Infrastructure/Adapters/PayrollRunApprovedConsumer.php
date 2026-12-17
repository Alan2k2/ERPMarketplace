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
 * SRA.pdf Page 21: Accounting consumer for payroll.run.approved.v1
 * Deduplicated via inbox_receipts; posts balanced Salaries Expense / Accounts Payable journal.
 */
final class PayrollRunApprovedConsumer implements EventConsumer
{
    public function __construct(
        private readonly PostJournal $postJournal,
    ) {}

    public function consumerName(): string
    {
        return 'accounting.payroll_run_approved_consumer';
    }

    public function handles(): array
    {
        return ['payroll.run.approved.v1'];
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

        $gross = (string) ($event->payload['total_gross'] ?? '0');
        if (! is_numeric($gross) || bccomp($gross, '0', 4) <= 0) {
            return;
        }

        $salaryExpense = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '5100')
            ->first();

        $payable = AccountModel::query()
            ->where('tenant_id', $event->tenantId)
            ->where('company_id', $event->companyId)
            ->where('code', '2000')
            ->first();

        if ($salaryExpense === null || $payable === null) {
            return;
        }

        $period = (string) ($event->payload['period_label'] ?? 'Payroll');
        $currency = (string) ($event->payload['currency'] ?? 'USD');
        $runId = $event->payload['payroll_run_id'] ?? $event->eventId;

        $this->postJournal->execute(new PostJournalCommand(
            tenantId: $event->tenantId,
            companyId: $event->companyId,
            entryDate: $event->occurredAt->format('Y-m-d'),
            description: "Auto-posted payroll accrual for period {$period}",
            currency: $currency,
            lines: [
                new JournalLineInput(
                    accountId: (int) $salaryExpense->id,
                    debit: number_format((float) $gross, 4, '.', ''),
                    credit: '0.0000',
                    description: "Gross payroll expense ({$period})",
                ),
                new JournalLineInput(
                    accountId: (int) $payable->id,
                    debit: '0.0000',
                    credit: number_format((float) $gross, 4, '.', ''),
                    description: "Payroll payable ({$period})",
                ),
            ],
            reference: "PAYROLL-{$runId}",
            externalIdempotencyKey: "event:{$event->eventId}",
            postedByUserId: isset($event->payload['actor_user_id']) ? (int) $event->payload['actor_user_id'] : null,
            correlationId: $event->correlationId,
        ));
    }
}
