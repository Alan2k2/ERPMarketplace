<?php

declare(strict_types=1);

namespace Nubicus\Projects\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TimesheetModel extends Model
{
    protected $table = 'prj_timesheets';

    protected $fillable = [
        'tenant_id', 'company_id', 'project_id', 'work_date', 'hours',
        'hourly_rate', 'billable_amount', 'currency', 'description', 'status', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ProjectModel::class, 'project_id');
    }
}
