<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class OutboxEventModel extends Model
{
    protected $table = 'outbox_events';

    protected $fillable = [
        'event_id',
        'tenant_id',
        'company_id',
        'correlation_id',
        'type',
        'schema_version',
        'payload_json',
        'status',
        'attempts',
        'last_error',
        'occurred_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'occurred_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
