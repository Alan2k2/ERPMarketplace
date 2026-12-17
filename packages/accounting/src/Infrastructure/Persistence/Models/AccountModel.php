<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class AccountModel extends Model
{
    protected $table = 'acc_accounts';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'code',
        'name',
        'type',
        'currency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
