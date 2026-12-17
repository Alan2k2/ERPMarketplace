<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;
use Nubicus\Accounting\Application\Queries\TrialBalanceQuery;
use Nubicus\PlatformCore\Domain\ValueObjects\ReadScope;

final class EloquentTrialBalanceQuery implements TrialBalanceQuery
{
    public function fetch(ReadScope $scope): array
    {
        $rows = DB::table('acc_accounts as a')
            ->leftJoin('acc_lines as l', function ($join) use ($scope): void {
                $join->on('l.account_id', '=', 'a.id')
                    ->where('l.tenant_id', '=', $scope->tenantId)
                    ->where('l.company_id', '=', $scope->companyId);
            })
            ->where('a.tenant_id', $scope->tenantId)
            ->where('a.company_id', $scope->companyId)
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->orderBy('a.code')
            ->select([
                'a.id as account_id',
                'a.code',
                'a.name',
                'a.type',
                DB::raw('COALESCE(SUM(l.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(l.credit), 0) as total_credit'),
            ])
            ->get();

        $formatted = [];
        $grandDebit = '0.0000';
        $grandCredit = '0.0000';

        foreach ($rows as $row) {
            $debit = number_format((float) $row->total_debit, 4, '.', '');
            $credit = number_format((float) $row->total_credit, 4, '.', '');
            $balance = bcsub($debit, $credit, 4);

            $grandDebit = bcadd($grandDebit, $debit, 4);
            $grandCredit = bcadd($grandCredit, $credit, 4);

            $formatted[] = [
                'account_id' => (int) $row->account_id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'type' => (string) $row->type,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];
        }

        return [
            'rows' => $formatted,
            'total_debit' => $grandDebit,
            'total_credit' => $grandCredit,
            'is_balanced' => bccomp($grandDebit, $grandCredit, 4) === 0,
        ];
    }
}
