<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class PosSaleModel extends Model
{
    protected $table = 'pos_sales';

    protected $fillable = [
        'tenant_id', 'company_id', 'receipt_number', 'customer_name',
        'payment_method', 'subtotal', 'tax_amount', 'total_amount',
        'currency', 'items_json', 'cashier_user_id', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'items_json' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
