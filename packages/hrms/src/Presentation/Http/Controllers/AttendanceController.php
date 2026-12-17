<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Hrms\Infrastructure\Persistence\Models\AttendanceModel;
use Nubicus\Hrms\Infrastructure\Persistence\Models\EmployeeModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class AttendanceController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $records = AttendanceModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'tenant_id', 'company_id', 'employee_id', 'work_date', 'status', 'hours_worked', 'notes'])
            ->with([
                'employee' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'employee_code', 'full_name']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($records);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'employee_id' => ['required', 'integer'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::in(['present', 'absent', 'half_day', 'remote'])],
            'hours_worked' => ['sometimes', 'numeric', 'min:0', 'max:24'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $employeeExists = EmployeeModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', (int) $validated['employee_id'])
            ->exists();

        if (! $employeeExists) {
            return response()->json(['error' => 'invalid_employee', 'message' => 'Employee not found in active scope.'], 422);
        }

        $record = AttendanceModel::query()->updateOrCreate(
            [
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'employee_id' => (int) $validated['employee_id'],
                'work_date' => $validated['work_date'],
            ],
            [
                'status' => $validated['status'] ?? 'present',
                'hours_worked' => $validated['hours_worked'] ?? 8.00,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return response()->json(['data' => $record], 201);
    }
}
