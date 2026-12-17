<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\Contracts;

use Nubicus\PlatformCore\Domain\Events\DomainEvent;

interface Outbox
{
    public function record(DomainEvent $event): void;
}
