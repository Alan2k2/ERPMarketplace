<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Nubicus\Accounting\Application\Queries\JournalList;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;
use Nubicus\PlatformCore\Domain\ValueObjects\ReadScope;

/**
 * SRA.pdf Page 9-12 compliant read query:
 * Explicit column projections, tenant+company scoped eager loading, cursor pagination,
 * bounded page size, zero N+1 queries.
 */
final class EloquentJournalList implements JournalList
{
    public function page(ReadScope $scope, int $size): CursorPaginator
    {
        return JournalModel::query()
            ->where('tenant_id', $scope->tenantId)
            ->where('company_id', $scope->companyId)
            ->select([
                'id',
                'tenant_id',
                'company_id',
                'journal_number',
                'entry_date',
                'reference',
                'description',
                'currency',
                'status',
                'posted_at',
            ])
            ->with([
                'lines' => fn ($q) => $q
                    ->where('tenant_id', $scope->tenantId)
                    ->where('company_id', $scope->companyId)
                    ->select([
                        'id',
                        'tenant_id',
                        'company_id',
                        'journal_id',
                        'account_id',
                        'description',
                        'debit',
                        'credit',
                    ])
                    ->with([
                        'account' => fn ($aq) => $aq
                            ->where('tenant_id', $scope->tenantId)
                            ->where('company_id', $scope->companyId)
                            ->select(['id', 'tenant_id', 'company_id', 'code', 'name', 'type']),
                    ]),
            ])
            ->withCount([
                'lines' => fn ($q) => $q
                    ->where('tenant_id', $scope->tenantId)
                    ->where('company_id', $scope->companyId),
            ])
            ->orderByDesc('id')
            ->cursorPaginate(min(max($size, 1), 100));
    }
}
