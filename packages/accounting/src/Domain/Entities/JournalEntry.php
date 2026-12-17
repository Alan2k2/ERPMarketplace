<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Domain\Entities;

use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Str;
use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;

final class JournalEntry
{
    private ?int $id = null;

    /**
     * @param  list<JournalLineInput>  $lines
     */
    private function __construct(
        public readonly int $tenantId,
        public readonly int $companyId,
        public readonly string $journalNumber,
        public readonly string $entryDate,
        public readonly string $description,
        public readonly string $currency,
        public readonly ?string $reference,
        public readonly ?string $externalIdempotencyKey,
        public readonly ?int $postedByUserId,
        public readonly array $lines,
        public readonly ?string $correlationId = null,
    ) {}

    public static function fromCommand(PostJournalCommand $cmd, string $journalNumber): self
    {
        return new self(
            tenantId: $cmd->tenantId,
            companyId: $cmd->companyId,
            journalNumber: $journalNumber,
            entryDate: $cmd->entryDate,
            description: $cmd->description,
            currency: strtoupper($cmd->currency),
            reference: $cmd->reference,
            externalIdempotencyKey: $cmd->externalIdempotencyKey,
            postedByUserId: $cmd->postedByUserId,
            lines: $cmd->lines,
            correlationId: $cmd->correlationId,
        );
    }

    public function assertBalanced(): void
    {
        if (count($this->lines) < 2) {
            throw new DomainException('A double-entry journal must contain at least 2 lines.');
        }

        $totalDebit = '0.0000';
        $totalCredit = '0.0000';

        foreach ($this->lines as $line) {
            $totalDebit = bcadd($totalDebit, $line->debit, 4);
            $totalCredit = bcadd($totalCredit, $line->credit, 4);
        }

        if (bccomp($totalDebit, '0.0000', 4) <= 0) {
            throw new DomainException('Journal total amount must be greater than zero.');
        }

        if (bccomp($totalDebit, $totalCredit, 4) !== 0) {
            throw new DomainException("Unbalanced journal entry: total debit ({$totalDebit}) does not equal total credit ({$totalCredit}).");
        }
    }

    public function totalAmount(): string
    {
        $totalDebit = '0.0000';
        foreach ($this->lines as $line) {
            $totalDebit = bcadd($totalDebit, $line->debit, 4);
        }

        return $totalDebit;
    }

    public function assignId(int $id): void
    {
        $this->id = $id;
    }

    public function id(): int
    {
        if ($this->id === null) {
            throw new DomainException('Journal has not been persisted yet.');
        }

        return $this->id;
    }

    public function postedEvent(): DomainEvent
    {
        return new DomainEvent(
            eventId: (string) Str::uuid(),
            tenantId: $this->tenantId,
            companyId: $this->companyId,
            type: 'accounting.journal.posted.v1',
            schemaVersion: 'v1',
            payload: [
                'journal_id' => $this->id(),
                'journal_number' => $this->journalNumber,
                'entry_date' => $this->entryDate,
                'currency' => $this->currency,
                'total_amount' => $this->totalAmount(),
                'reference' => $this->reference,
            ],
            occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
            correlationId: $this->correlationId,
        );
    }
}
