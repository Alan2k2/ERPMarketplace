<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AttendanceModel extends Model
{
    protected $table = 'hr_attendance';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'employee_id',
        'work_date',
        'status',
        'hours_worked',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeModel::class, 'employee_id');
    }
}
