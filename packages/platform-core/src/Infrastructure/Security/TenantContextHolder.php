<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Security;

use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;
use RuntimeException;

final class TenantContextHolder
{
    private ?TenantContext $context = null;

    public function set(TenantContext $context): void
    {
        $this->context = $context;
    }

    public function get(): TenantContext
    {
        if ($this->context === null) {
            throw new RuntimeException('TenantContext has not been resolved for the current request.');
        }

        return $this->context;
    }

    public function getOrNull(): ?TenantContext
    {
        return $this->context;
    }

    public function clear(): void
    {
        $this->context = null;
    }
}
