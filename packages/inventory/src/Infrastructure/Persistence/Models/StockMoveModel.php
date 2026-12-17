<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StockMoveModel extends Model
{
    protected $table = 'inv_stock_moves';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'item_id',
        'bin_id',
        'move_type',
        'quantity_delta',
        'unit_cost',
        'reference',
        'notes',
        'actor_user_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemModel::class, 'item_id');
    }

    public function bin(): BelongsTo
    {
        return $this->belongsTo(BinModel::class, 'bin_id');
    }
}
