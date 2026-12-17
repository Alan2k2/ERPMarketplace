<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Nubicus\Accounting\Application\Queries\TrialBalanceQuery;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ReportController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly TrialBalanceQuery $trialBalance,
    ) {}

    public function trialBalance(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'data' => $this->trialBalance->fetch($ctx->toReadScope()),
        ]);
    }

    /**
     * Profit & Loss (Income Statement) and Balance Sheet derived directly from the General Ledger.
     */
    public function financialStatements(): JsonResponse
    {
        $ctx = $this->holder->get();
        $tb = $this->trialBalance->fetch($ctx->toReadScope());

        $revenue = '0.0000';
        $expenses = '0.0000';
        $assets = '0.0000';
        $liabilities = '0.0000';
        $equity = '0.0000';

        $plRows = [];
        $bsRows = [];

        foreach ($tb['rows'] as $row) {
            if ($row['type'] === 'revenue') {
                $net = bcsub($row['credit'], $row['debit'], 4);
                $revenue = bcadd($revenue, $net, 4);
                $plRows[] = [...$row, 'amount' => $net];
            } elseif ($row['type'] === 'expense') {
                $net = bcsub($row['debit'], $row['credit'], 4);
                $expenses = bcadd($expenses, $net, 4);
                $plRows[] = [...$row, 'amount' => $net];
            } elseif ($row['type'] === 'asset') {
                $net = bcsub($row['debit'], $row['credit'], 4);
                $assets = bcadd($assets, $net, 4);
                $bsRows[] = [...$row, 'amount' => $net];
            } elseif ($row['type'] === 'liability') {
                $net = bcsub($row['credit'], $row['debit'], 4);
                $liabilities = bcadd($liabilities, $net, 4);
                $bsRows[] = [...$row, 'amount' => $net];
            } elseif ($row['type'] === 'equity') {
                $net = bcsub($row['credit'], $row['debit'], 4);
                $equity = bcadd($equity, $net, 4);
                $bsRows[] = [...$row, 'amount' => $net];
            }
        }

        $netIncome = bcsub($revenue, $expenses, 4);

        return response()->json([
            'data' => [
                'profit_and_loss' => [
                    'total_revenue' => $revenue,
                    'total_expenses' => $expenses,
                    'net_income' => $netIncome,
                    'rows' => $plRows,
                ],
                'balance_sheet' => [
                    'total_assets' => $assets,
                    'total_liabilities' => $liabilities,
                    'total_equity' => bcadd($equity, $netIncome, 4),
                    'retained_earnings' => $netIncome,
                    'rows' => $bsRows,
                ],
            ],
        ]);
    }

    public function aging(): JsonResponse
    {
        $ctx = $this->holder->get();
        $today = Carbon::now('UTC')->startOfDay();
        $open = DB::table('acc_invoices')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('status', 'issued')
            ->get();

        $arCurrent = 0.0; $arOverdue = 0.0; $apCurrent = 0.0; $apOverdue = 0.0;
        foreach ($open as $inv) {
            $amt = (float) $inv->total_amount;
            $isOverdue = Carbon::parse($inv->due_date)->lt($today);
            if ($inv->invoice_type === 'receivable') {
                $isOverdue ? $arOverdue += $amt : $arCurrent += $amt;
            } else {
                $isOverdue ? $apOverdue += $amt : $apCurrent += $amt;
            }
        }

        return response()->json([
            'data' => [
                'ar_current' => round($arCurrent, 2),
                'ar_overdue' => round($arOverdue, 2),
                'ap_current' => round($apCurrent, 2),
                'ap_overdue' => round($apOverdue, 2),
                'open_documents_count' => $open->count(),
            ],
        ]);
    }
}
