<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class Entitlement extends Model
{
    protected $table = 'entitlements';

    protected $fillable = [
        'tenant_id',
        'app_slug',
        'status',
        'granted_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
