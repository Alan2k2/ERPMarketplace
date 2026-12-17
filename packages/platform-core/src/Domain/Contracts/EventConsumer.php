<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Domain\Contracts;

use Nubicus\PlatformCore\Domain\Events\DomainEvent;

interface EventConsumer
{
    public function consumerName(): string;

    /**
     * Event types this consumer handles, e.g. ['crm.deal.won.v1'].
     *
     * @return list<string>
     */
    public function handles(): array;

    public function handle(DomainEvent $event): void;
}
