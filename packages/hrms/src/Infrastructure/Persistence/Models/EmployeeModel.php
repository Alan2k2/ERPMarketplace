<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class EmployeeModel extends Model
{
    protected $table = 'hr_employees';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'employee_code',
        'full_name',
        'email',
        'department',
        'designation',
        'base_monthly_salary',
        'currency',
        'hired_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'hired_at' => 'date:Y-m-d',
        ];
    }
}
