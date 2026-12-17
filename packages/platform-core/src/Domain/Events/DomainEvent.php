<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\Events;

use DateTimeImmutable;

final readonly class DomainEvent
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $eventId,
        public int $tenantId,
        public ?int $companyId,
        public string $type,
        public string $schemaVersion,
        public array $payload,
        public DateTimeImmutable $occurredAt,
        public ?string $correlationId = null,
    ) {}
}
