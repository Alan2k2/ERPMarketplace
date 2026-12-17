<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\ValueObjects;

final readonly class TenantContext
{
    public function __construct(
        public int $tenantId,
        public int $companyId,
        public int $userId,
        public bool $isOwner,
        public string $correlationId,
        public ?int $branchId = null,
    ) {}

    public function toReadScope(): ReadScope
    {
        return new ReadScope(
            tenantId: $this->tenantId,
            companyId: $this->companyId,
            userId: $this->userId,
            branchId: $this->branchId,
        );
    }
}
