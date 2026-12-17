<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\ValueObjects;

final readonly class ReadScope
{
    public function __construct(
        public int $tenantId,
        public int $companyId,
        public int $userId,
        public ?int $branchId = null,
    ) {}
}
