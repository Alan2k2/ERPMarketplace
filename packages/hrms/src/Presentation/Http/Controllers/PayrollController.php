<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Nubicus\Hrms\Application\UseCases\ApprovePayrollRun;
use Nubicus\Hrms\Application\UseCases\CreatePayrollRun;
use Nubicus\Hrms\Infrastructure\Persistence\Models\PayrollRunModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class PayrollController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly CreatePayrollRun $createRun,
        private readonly ApprovePayrollRun $approveRun,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $runs = PayrollRunModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'tenant_id', 'company_id', 'period_label', 'currency',
                'total_gross', 'total_deductions', 'total_net', 'status', 'approved_at', 'created_at',
            ])
            ->withCount([
                'lines' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($runs);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:32'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'deduction_rate_percent' => ['sometimes', 'numeric', 'min:0', 'max:60'],
        ]);

        try {
            $run = $this->createRun->execute(
                context: $ctx,
                periodLabel: $validated['period_label'],
                currency: $validated['currency'] ?? 'USD',
                deductionRatePercent: number_format((float) ($validated['deduction_rate_percent'] ?? 10.0), 2, '.', ''),
            );

            return response()->json(['data' => $run], 201);
        } catch (DomainException $e) {
            return response()->json(['error' => 'payroll_error', 'message' => $e->getMessage()], 422);
        }
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $strictMakerChecker = $request->boolean('strict_maker_checker', false);

        try {
            $run = $this->approveRun->execute($ctx, $id, $strictMakerChecker);

            return response()->json(['data' => $run]);
        } catch (DomainException $e) {
            $status = str_contains($e->getMessage(), 'Maker-checker') ? 403 : 422;

            return response()->json(['error' => 'payroll_approval_denied', 'message' => $e->getMessage()], $status);
        }
    }

    public function lines(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $run = PayrollRunModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->with([
                'lines' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->with(['employee' => fn ($eq) => $eq->where('tenant_id', $ctx->tenantId)->select(['id', 'employee_code', 'full_name'])]),
            ])
            ->firstOrFail();

        return response()->json(['data' => $run->lines]);
    }
}
