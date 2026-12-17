<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Events;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Domain\Contracts\EventConsumer;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\InboxReceipt;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\OutboxEventModel;
use Throwable;

final class OutboxDispatcher
{
    /** @var list<EventConsumer> */
    private array $consumers = [];

    private int $maxAttempts = 5;

    public function registerConsumer(EventConsumer $consumer): void
    {
        $this->consumers[] = $consumer;
    }

    /**
     * Dispatch pending outbox events. Each consumer is guarded by inbox_receipts deduplication.
     *
     * @return array{dispatched: int, failed: int, skipped_duplicates: int}
     */
    public function dispatchPending(?int $tenantId = null, int $limit = 50): array
    {
        $query = OutboxEventModel::query()
            ->whereIn('status', ['pending', 'failed'])
            ->where('attempts', '<', $this->maxAttempts)
            ->orderBy('id')
            ->limit($limit);

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        $events = $query->get();

        $dispatched = 0;
        $failed = 0;
        $skippedDuplicates = 0;

        foreach ($events as $row) {
            $domainEvent = new DomainEvent(
                eventId: $row->event_id,
                tenantId: (int) $row->tenant_id,
                companyId: $row->company_id !== null ? (int) $row->company_id : null,
                type: $row->type,
                schemaVersion: $row->schema_version,
                payload: $row->payload_json ?? [],
                occurredAt: DateTimeImmutable::createFromInterface($row->occurred_at),
                correlationId: $row->correlation_id,
            );

            $result = $this->deliverToConsumers($domainEvent);

            if ($result['error'] === null) {
                $row->update([
                    'status' => 'published',
                    'attempts' => $row->attempts + 1,
                    'last_error' => null,
                    'published_at' => Carbon::now('UTC'),
                ]);
                $dispatched++;
                $skippedDuplicates += $result['skipped'];
            } else {
                $nextAttempts = $row->attempts + 1;
                $row->update([
                    'status' => $nextAttempts >= $this->maxAttempts ? 'dead_letter' : 'failed',
                    'attempts' => $nextAttempts,
                    'last_error' => $result['error'],
                ]);
                $failed++;
            }
        }

        return [
            'dispatched' => $dispatched,
            'failed' => $failed,
            'skipped_duplicates' => $skippedDuplicates,
        ];
    }

    /**
     * Deliver a single DomainEvent directly to matching consumers with inbox deduplication.
     * Useful both for outbox dispatch and explicit idempotency/duplicate-delivery tests.
     *
     * @return array{processed: int, skipped: int, error: ?string}
     */
    public function deliverToConsumers(DomainEvent $event): array
    {
        $processed = 0;
        $skipped = 0;

        foreach ($this->consumers as $consumer) {
            if (! in_array($event->type, $consumer->handles(), true)) {
                continue;
            }

            $alreadyProcessed = InboxReceipt::query()
                ->where('tenant_id', $event->tenantId)
                ->where('consumer', $consumer->consumerName())
                ->where('event_id', $event->eventId)
                ->where('status', 'processed')
                ->exists();

            if ($alreadyProcessed) {
                $skipped++;

                continue;
            }

            try {
                DB::transaction(function () use ($consumer, $event): void {
                    $consumer->handle($event);

                    InboxReceipt::query()->updateOrCreate(
                        [
                            'tenant_id' => $event->tenantId,
                            'consumer' => $consumer->consumerName(),
                            'event_id' => $event->eventId,
                        ],
                        [
                            'status' => 'processed',
                            'processed_at' => Carbon::now('UTC'),
                            'last_error' => null,
                        ]
                    );
                });

                $processed++;
            } catch (Throwable $e) {
                return [
                    'processed' => $processed,
                    'skipped' => $skipped,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'error' => null,
        ];
    }
}
