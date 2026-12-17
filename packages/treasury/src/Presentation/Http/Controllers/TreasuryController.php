<?php

declare(strict_types=1);

namespace Nubicus\Treasury\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class TreasuryController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'bank_accounts' => DB::table('tr_bank_accounts')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'expense_claims' => DB::table('tr_expense_claims')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'budgets' => DB::table('tr_budgets')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeBank(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'bank_name' => ['required', 'string', 'max:120'],
            'account_label' => ['required', 'string', 'max:120'],
            'balance' => ['required', 'numeric'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $id = DB::table('tr_bank_accounts')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'bank_name' => $v['bank_name'], 'account_label' => $v['account_label'],
            'balance' => number_format((float) $v['balance'], 4, '.', ''),
            'currency' => strtoupper($v['currency'] ?? 'USD'), 'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('tr_bank_accounts')->find($id)], 201);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'employee_name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $count = DB::table('tr_expense_claims')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('tr_expense_claims')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'claim_number' => sprintf('EXP-%05d', $count + 1),
            'employee_name' => $v['employee_name'], 'category' => $v['category'],
            'amount' => number_format((float) $v['amount'], 4, '.', ''),
            'currency' => 'USD', 'status' => 'submitted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('tr_expense_claims')->find($id)], 201);
    }

    public function approveExpense(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('tr_expense_claims')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'reimbursed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'reimbursed']);
    }

    public function storeBudget(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'department' => ['required', 'string', 'max:100'],
            'fiscal_period' => ['required', 'string', 'max:32'],
            'allocated_amount' => ['required', 'numeric', 'gt:0'],
            'spent_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $id = DB::table('tr_budgets')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'department' => $v['department'], 'fiscal_period' => $v['fiscal_period'],
            'allocated_amount' => number_format((float) $v['allocated_amount'], 4, '.', ''),
            'spent_amount' => number_format((float) ($v['spent_amount'] ?? 0), 4, '.', ''),
            'currency' => 'USD', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('tr_budgets')->find($id)], 201);
    }

    public function recordBankTransaction(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'direction' => ['required', 'in:deposit,withdrawal'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $bank = DB::table('tr_bank_accounts')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->first();

        if ($bank === null) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $delta = number_format((float) $v['amount'], 4, '.', '');
        $next = $v['direction'] === 'deposit'
            ? bcadd((string) $bank->balance, $delta, 4)
            : bcsub((string) $bank->balance, $delta, 4);

        DB::table('tr_bank_accounts')->where('id', $id)->update(['balance' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('tr_bank_accounts')->find($id)]);
    }

    public function recordBudgetSpend(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['amount' => ['required', 'numeric', 'gt:0']]);

        $budget = DB::table('tr_budgets')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->first();

        if ($budget === null) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $next = bcadd((string) $budget->spent_amount, number_format((float) $v['amount'], 4, '.', ''), 4);
        DB::table('tr_budgets')->where('id', $id)->update(['spent_amount' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('tr_budgets')->find($id)]);
    }
}
