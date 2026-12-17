<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class AccountController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(): JsonResponse
    {
        $ctx = $this->holder->get();

        $accounts = AccountModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'code', 'name', 'type', 'currency', 'is_active'])
            ->orderBy('code')
            ->get();

        return response()->json(['data' => $accounts]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('acc_accounts', 'code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $account = AccountModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'is_active' => true,
        ]);

        return response()->json([
            'data' => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'currency' => $account->currency,
                'is_active' => $account->is_active,
            ],
        ], 201);
    }
}
