<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PayrollLineModel extends Model
{
    protected $table = 'hr_payroll_lines';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'payroll_run_id',
        'employee_id',
        'gross_pay',
        'deductions',
        'net_pay',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeModel::class, 'employee_id');
    }
}
