<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence;

use Illuminate\Support\Carbon;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\OutboxEventModel;

final class EloquentOutbox implements Outbox
{
    public function record(DomainEvent $event): void
    {
        OutboxEventModel::query()->create([
            'event_id' => $event->eventId,
            'tenant_id' => $event->tenantId,
            'company_id' => $event->companyId,
            'correlation_id' => $event->correlationId,
            'type' => $event->type,
            'schema_version' => $event->schemaVersion,
            'payload_json' => $event->payload,
            'status' => 'pending',
            'attempts' => 0,
            'occurred_at' => Carbon::instance($event->occurredAt)->utc(),
        ]);
    }
}
