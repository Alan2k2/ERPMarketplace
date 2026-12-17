<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class ItemModel extends Model
{
    protected $table = 'inv_items';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'sku',
        'name',
        'uom',
        'unit_cost',
        'currency',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
