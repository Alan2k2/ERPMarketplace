<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Application\Queries;

use Nubicus\PlatformCore\Domain\ValueObjects\ReadScope;

interface TrialBalanceQuery
{
    /**
     * @return array{
     *     rows: list<array{account_id: int, code: string, name: string, type: string, debit: string, credit: string, balance: string}>,
     *     total_debit: string,
     *     total_credit: string,
     *     is_balanced: bool
     * }
     */
    public function fetch(ReadScope $scope): array;
}
