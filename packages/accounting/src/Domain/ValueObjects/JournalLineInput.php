<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Domain\ValueObjects;

use DomainException;

final readonly class JournalLineInput
{
    public function __construct(
        public int $accountId,
        public string $debit,
        public string $credit,
        public ?string $description = null,
    ) {
        if (! is_numeric($this->debit) || ! is_numeric($this->credit)) {
            throw new DomainException('Journal line amounts must be numeric.');
        }

        if (bccomp($this->debit, '0', 4) < 0 || bccomp($this->credit, '0', 4) < 0) {
            throw new DomainException('Journal line debit and credit cannot be negative.');
        }

        $hasDebit = bccomp($this->debit, '0', 4) > 0;
        $hasCredit = bccomp($this->credit, '0', 4) > 0;

        if ($hasDebit && $hasCredit) {
            throw new DomainException('A single journal line cannot contain both debit and credit amounts.');
        }

        if (! $hasDebit && ! $hasCredit) {
            throw new DomainException('Each journal line must have either a debit or credit amount greater than zero.');
        }
    }
}
