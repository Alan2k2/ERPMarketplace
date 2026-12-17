<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Application\UseCases;

use DomainException;
use Illuminate\Support\Carbon;
use Nubicus\Hrms\Infrastructure\Persistence\Models\EmployeeModel;
use Nubicus\Hrms\Infrastructure\Persistence\Models\PayrollLineModel;
use Nubicus\Hrms\Infrastructure\Persistence\Models\PayrollRunModel;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

final class CreatePayrollRun
{
    public function __construct(
        private readonly TransactionManager $tx,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(
        TenantContext $context,
        string $periodLabel,
        string $currency = 'USD',
        string $deductionRatePercent = '10.00',
    ): PayrollRunModel {
        return $this->tx->run(function () use ($context, $periodLabel, $currency, $deductionRatePercent): PayrollRunModel {
            $exists = PayrollRunModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('period_label', $periodLabel)
                ->exists();

            if ($exists) {
                throw new DomainException("Payroll run for period '{$periodLabel}' already exists.");
            }

            $employees = EmployeeModel::query()
                ->where('tenant_id', $context->tenantId)
                ->where('company_id', $context->companyId)
                ->where('status', 'active')
                ->select(['id', 'base_monthly_salary'])
                ->get();

            if ($employees->isEmpty()) {
                throw new DomainException('Cannot create payroll run with zero active employees.');
            }

            $rateFraction = bcdiv($deductionRatePercent, '100', 6);
            $totalGross = '0.0000';
            $totalDeductions = '0.0000';
            $totalNet = '0.0000';
            $linePayloads = [];

            foreach ($employees as $emp) {
                $gross = number_format((float) $emp->base_monthly_salary, 4, '.', '');
                $deduction = bcmul($gross, $rateFraction, 4);
                $net = bcsub($gross, $deduction, 4);

                $totalGross = bcadd($totalGross, $gross, 4);
                $totalDeductions = bcadd($totalDeductions, $deduction, 4);
                $totalNet = bcadd($totalNet, $net, 4);

                $linePayloads[] = [
                    'employee_id' => $emp->id,
                    'gross_pay' => $gross,
                    'deductions' => $deduction,
                    'net_pay' => $net,
                ];
            }

            $run = PayrollRunModel::query()->create([
                'tenant_id' => $context->tenantId,
                'company_id' => $context->companyId,
                'period_label' => $periodLabel,
                'currency' => strtoupper($currency),
                'total_gross' => $totalGross,
                'total_deductions' => $totalDeductions,
                'total_net' => $totalNet,
                'status' => 'draft',
                'created_by_user_id' => $context->userId,
            ]);

            $now = Carbon::now('UTC');
            $insertRows = array_map(fn (array $row): array => [
                'tenant_id' => $context->tenantId,
                'company_id' => $context->companyId,
                'payroll_run_id' => $run->id,
                'employee_id' => $row['employee_id'],
                'gross_pay' => $row['gross_pay'],
                'deductions' => $row['deductions'],
                'net_pay' => $row['net_pay'],
                'created_at' => $now,
                'updated_at' => $now,
            ], $linePayloads);

            PayrollLineModel::query()->insert($insertRows);

            $this->audit->record(
                tenantId: $context->tenantId,
                companyId: $context->companyId,
                actorUserId: $context->userId,
                action: 'hrms.payroll.create',
                outcome: 'allowed',
                capability: 'hrms.payroll.run',
                resourceType: 'hr_payroll_run',
                resourceId: (string) $run->id,
                correlationId: $context->correlationId,
                metadata: ['period_label' => $periodLabel, 'employee_count' => count($insertRows)],
            );

            return $run;
        });
    }
}
