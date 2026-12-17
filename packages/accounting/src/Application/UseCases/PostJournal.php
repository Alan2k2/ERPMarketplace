<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Application\UseCases;

use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Domain\Entities\JournalEntry;
use Nubicus\Accounting\Domain\Ports\JournalRepository;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;

final class PostJournal
{
    public function __construct(
        private readonly JournalRepository $journals,
        private readonly TransactionManager $tx,
        private readonly Outbox $events,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(PostJournalCommand $cmd): int
    {
        return $this->tx->run(function () use ($cmd): int {
            // Prevent duplicate posting by unique external reference / idempotency key (SRA Page 6)
            if ($cmd->externalIdempotencyKey !== null && $cmd->externalIdempotencyKey !== '') {
                $existingId = $this->journals->findIdByExternalIdempotencyKey(
                    $cmd->tenantId,
                    $cmd->companyId,
                    $cmd->externalIdempotencyKey
                );
                if ($existingId !== null) {
                    return $existingId;
                }
            }

            $accountIds = array_values(array_unique(array_map(
                fn ($line) => $line->accountId,
                $cmd->lines
            )));
            $this->journals->assertAccountsBelongToScope($cmd->tenantId, $cmd->companyId, $accountIds);

            $number = $this->journals->nextJournalNumber($cmd->tenantId, $cmd->companyId);
            $journal = JournalEntry::fromCommand($cmd, $number);
            $journal->assertBalanced();

            $id = $this->journals->save($journal);
            $journal->assignId($id);

            $this->events->record($journal->postedEvent());

            $this->audit->record(
                tenantId: $cmd->tenantId,
                companyId: $cmd->companyId,
                actorUserId: $cmd->postedByUserId,
                action: 'accounting.journal.post',
                outcome: 'allowed',
                capability: 'accounting.journal.post',
                resourceType: 'acc_journal',
                resourceId: (string) $id,
                correlationId: $cmd->correlationId,
                metadata: [
                    'journal_number' => $number,
                    'total_amount' => $journal->totalAmount(),
                ],
            );

            return $id;
        });
    }
}
