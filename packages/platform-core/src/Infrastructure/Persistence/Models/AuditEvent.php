<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class AuditEvent extends Model
{
    public $timestamps = false;

    protected $table = 'audit_events';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'actor_user_id',
        'action',
        'capability',
        'resource_type',
        'resource_id',
        'outcome',
        'reason',
        'ip_address',
        'correlation_id',
        'metadata_json',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
