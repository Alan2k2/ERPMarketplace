<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class TenantApplication extends Model
{
    protected $table = 'tenant_applications';

    protected $fillable = [
        'tenant_id',
        'app_slug',
        'installed_version',
        'status',
        'provisioning_state_json',
        'last_error',
        'installed_at',
        'disabled_at',
    ];

    protected function casts(): array
    {
        return [
            'provisioning_state_json' => 'array',
            'installed_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }
}
