<?php

declare(strict_types=1);

namespace Nubicus\Manufacturing\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class QcInspectionModel extends Model
{
    protected $table = 'mfg_qc_inspections';

    protected $fillable = [
        'tenant_id', 'company_id', 'work_order_id', 'result',
        'defects_found', 'notes', 'inspector_user_id', 'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
        ];
    }
}
