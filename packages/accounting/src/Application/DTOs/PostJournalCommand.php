<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Application\DTOs;

use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;

final readonly class PostJournalCommand
{
    /**
     * @param  list<JournalLineInput>  $lines
     */
    public function __construct(
        public int $tenantId,
        public int $companyId,
        public string $entryDate,
        public string $description,
        public string $currency,
        public array $lines,
        public ?string $reference = null,
        public ?string $externalIdempotencyKey = null,
        public ?int $postedByUserId = null,
        public ?string $correlationId = null,
    ) {}
}
