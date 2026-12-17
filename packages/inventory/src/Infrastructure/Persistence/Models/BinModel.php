<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class BinModel extends Model
{
    protected $table = 'inv_bins';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
