<?php

declare(strict_types=1);

namespace Nubicus\Inventory\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PurchaseOrderModel extends Model
{
    protected $table = 'inv_purchase_orders';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'po_number',
        'supplier_name',
        'item_id',
        'bin_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'currency',
        'status',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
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
