<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class AppVersion extends Model
{
    protected $table = 'app_versions';

    protected $fillable = [
        'application_id',
        'version',
        'manifest_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'manifest_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
