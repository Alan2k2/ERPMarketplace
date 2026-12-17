<?php

declare(strict_types=1);

namespace Nubicus\Manufacturing\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class WorkOrderModel extends Model
{
    protected $table = 'mfg_work_orders';

    protected $fillable = [
        'tenant_id', 'company_id', 'bom_id', 'wo_number',
        'planned_qty', 'produced_qty', 'scrap_qty', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(BomModel::class, 'bom_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(QcInspectionModel::class, 'work_order_id');
    }
}
