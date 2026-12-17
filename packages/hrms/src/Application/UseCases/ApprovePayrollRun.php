<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Application\UseCases;

use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Nubicus\Hrms\Infrastructure\Persistence\Models\PayrollRunModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

/**
 * SRA.pdf Page 21: Approve payroll run -> enforce tenant policy -> write payroll and
 * outbox (payroll.run.approved.v1) in the same database transaction.
 */
final class ApprovePayrollRun
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(TenantContext $context, int $runId, bool $strictMakerChecker = false): PayrollRunModel
    {
        return $this->tx->run(function () use ($context, $runId, $strictMakerChecker): PayrollRunModel {
            $run = PayrollRunModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('id', $runId)
                ->lockForUpdate()
                ->first();

            if ($run === null) {
                throw new DomainException('Payroll run not found in the active tenant and company.');
            }

            if ($run->status === 'approved') {
                return $run;
            }

            // SRA.pdf Page 17 Gate 6: Maker-checker invariant
            if (($strictMakerChecker || ! $context->isOwner) && (int) $run->created_by_user_id === $context->userId) {
                $this->audit->record(
                    tenantId: $context->tenantId,
                    companyId: $context->companyId,
                    actorUserId: $context->userId,
                    action: 'hrms.payroll.approve',
                    outcome: 'denied',
                    capability: 'hrms.payroll.approve',
                    resourceType: 'hr_payroll_run',
                    resourceId: (string) $run->id,
                    reason: 'maker_checker_violation',
                    correlationId: $context->correlationId,
                );

                throw new DomainException('Maker-checker violation: the creator of a payroll run cannot approve it.');
            }

            $run->update([
                'status' => 'approved',
                'approved_by_user_id' => $context->userId,
                'approved_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                type: 'payroll.run.approved.v1',
                schemaVersion: 'v1',
                payload: [
                    'payroll_run_id' => $run->id,
                    'period_label' => $run->period_label,
                    'currency' => $run->currency,
                    'total_gross' => (string) $run->total_gross,
                    'total_deductions' => (string) $run->total_deductions,
                    'total_net' => (string) $run->total_net,
                    'actor_user_id' => $context->userId,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $context->correlationId,
            ));

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'hrms.payroll.approve',
                outcome: 'allowed',
                capability: 'hrms.payroll.approve',
                resourceType: 'hr_payroll_run',
                resourceId: (string) $run->id,
                correlationId: $context->correlationId,
                metadata: ['period_label' => $run->period_label],
            );

            return $run->refresh();
        });
    }
}
