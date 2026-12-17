<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Persistence;

use DomainException;
use Illuminate\Support\Carbon;
use Nubicus\Accounting\Domain\Entities\JournalEntry;
use Nubicus\Accounting\Domain\Ports\JournalRepository;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalLineModel;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;

final class EloquentJournalRepository implements JournalRepository
{
    public function findIdByExternalIdempotencyKey(int $tenantId, int $companyId, string $key): ?int
    {
        $id = JournalModel::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->where('external_idempotency_key', $key)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public function nextJournalNumber(int $tenantId, int $companyId): string
    {
        $count = JournalModel::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->lockForUpdate()
            ->count();

        return sprintf('JRN-%06d', $count + 1);
    }

    public function assertAccountsBelongToScope(int $tenantId, int $companyId, array $accountIds): void
    {
        $validCount = AccountModel::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereIn('id', $accountIds)
            ->count();

        if ($validCount !== count($accountIds)) {
            throw new DomainException('One or more accounts do not exist or are inactive in the active tenant and company.');
        }
    }

    public function save(JournalEntry $journal): int
    {
        $model = JournalModel::query()->create([
            'tenant_id' => $journal->tenantId,
            'company_id' => $journal->companyId,
            'journal_number' => $journal->journalNumber,
            'entry_date' => $journal->entryDate,
            'reference' => $journal->reference,
            'description' => $journal->description,
            'currency' => $journal->currency,
            'status' => 'posted',
            'external_idempotency_key' => $journal->externalIdempotencyKey,
            'posted_by_user_id' => $journal->postedByUserId,
            'posted_at' => Carbon::now('UTC'),
        ]);

        $now = Carbon::now('UTC');
        $rows = [];
        foreach ($journal->lines as $line) {
            $rows[] = [
                'tenant_id' => $journal->tenantId,
                'company_id' => $journal->companyId,
                'journal_id' => $model->id,
                'account_id' => $line->accountId,
                'description' => $line->description,
                'debit' => number_format((float) $line->debit, 4, '.', ''),
                'credit' => number_format((float) $line->credit, 4, '.', ''),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        JournalLineModel::query()->insert($rows);

        return (int) $model->id;
    }
}
