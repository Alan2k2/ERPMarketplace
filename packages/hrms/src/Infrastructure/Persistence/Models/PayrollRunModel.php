<?php

declare(strict_types=1);

namespace Nubicus\Hrms\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PayrollRunModel extends Model
{
    protected $table = 'hr_payroll_runs';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'period_label',
        'currency',
        'total_gross',
        'total_deductions',
        'total_net',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollLineModel::class, 'payroll_run_id');
    }
}
