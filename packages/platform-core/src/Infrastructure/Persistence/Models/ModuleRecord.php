<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class ModuleRecord extends Model
{
    protected $table = 'module_records';

    protected $fillable = [
        'tenant_id', 'company_id', 'module_num', 'reference_code', 'title',
        'counterparty', 'category', 'amount', 'quantity', 'currency',
        'target_date', 'priority', 'status', 'notes', 'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date:Y-m-d',
        ];
    }
}
