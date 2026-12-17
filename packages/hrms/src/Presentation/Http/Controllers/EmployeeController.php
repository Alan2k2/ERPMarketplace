<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Hrms\Infrastructure\Persistence\Models\EmployeeModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class EmployeeController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $employees = EmployeeModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'employee_code', 'full_name', 'email', 'department',
                'designation', 'base_monthly_salary', 'currency', 'hired_at', 'status',
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($employees);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'employee_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('hr_employees', 'employee_code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:180'],
            'department' => ['nullable', 'string', 'max:100'],
            'designation' => ['nullable', 'string', 'max:100'],
            'base_monthly_salary' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'hired_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $employee = EmployeeModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'employee_code' => $validated['employee_code'],
            'full_name' => $validated['full_name'],
            'email' => $validated['email'] ?? null,
            'department' => $validated['department'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'base_monthly_salary' => number_format((float) $validated['base_monthly_salary'], 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'hired_at' => $validated['hired_at'] ?? null,
            'status' => 'active',
        ]);

        return response()->json(['data' => $employee], 201);
    }

    public function markExited(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $employee = EmployeeModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->firstOrFail();

        $employee->update(['status' => 'exited']);

        return response()->json(['data' => $employee->refresh()]);
    }
}
