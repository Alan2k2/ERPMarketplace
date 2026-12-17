<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Domain\Ports;

use Nubicus\Accounting\Domain\Entities\JournalEntry;

interface JournalRepository
{
    public function findIdByExternalIdempotencyKey(int $tenantId, int $companyId, string $key): ?int;

    public function nextJournalNumber(int $tenantId, int $companyId): string;

    /**
     * Assert that all given account IDs exist and are active within the tenant & company scope.
     *
     * @param  list<int>  $accountIds
     */
    public function assertAccountsBelongToScope(int $tenantId, int $companyId, array $accountIds): void;

    public function save(JournalEntry $journal): int;
}
