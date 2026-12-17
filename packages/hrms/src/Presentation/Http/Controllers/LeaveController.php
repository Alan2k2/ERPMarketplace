<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Nubicus\Hrms\Infrastructure\Persistence\Models\EmployeeModel;
use Nubicus\Hrms\Infrastructure\Persistence\Models\LeaveModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class LeaveController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $leaves = LeaveModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'tenant_id', 'company_id', 'employee_id', 'leave_type',
                'start_date', 'end_date', 'days', 'reason', 'status', 'decided_at',
            ])
            ->with([
                'employee' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'employee_code', 'full_name']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($leaves);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'employee_id' => ['required', 'integer'],
            'leave_type' => ['required', Rule::in(['annual', 'sick', 'unpaid'])],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'days' => ['required', 'numeric', 'min:0.5'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $employeeExists = EmployeeModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['employee_id'])
            ->exists();

        if (! $employeeExists) {
            return response()->json(['error' => 'invalid_employee', 'message' => 'Employee not found in active scope.'], 422);
        }

        $leave = LeaveModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'employee_id' => (int) $validated['employee_id'],
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $validated['days'],
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['data' => $leave], 201);
    }

    public function decide(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $leave = LeaveModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->firstOrFail();

        $leave->update([
            'status' => $validated['status'],
            'approved_by_user_id' => $ctx->userId,
            'decided_at' => Carbon::now('UTC'),
        ]);

        return response()->json(['data' => $leave->refresh()]);
    }
}
