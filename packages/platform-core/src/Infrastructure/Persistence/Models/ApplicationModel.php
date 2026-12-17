<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ApplicationModel extends Model
{
    protected $table = 'applications';

    protected $fillable = [
        'slug',
        'name',
        'sku',
        'description',
        'entry_path',
        'latest_version',
        'manifest_json',
    ];

    protected function casts(): array
    {
        return [
            'manifest_json' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AppVersion::class, 'application_id');
    }
}
