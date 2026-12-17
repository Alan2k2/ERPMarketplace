<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class IdempotencyKey extends Model
{
    protected $table = 'idempotency_keys';

    protected $fillable = [
        'tenant_id',
        'actor_user_id',
        'action',
        'idempotency_key',
        'request_hash',
        'response_status',
        'response_body_json',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'response_body_json' => 'array',
            'expires_at' => 'datetime',
        ];
    }
}
