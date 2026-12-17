<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class JournalModel extends Model
{
    protected $table = 'acc_journals';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'journal_number',
        'entry_date',
        'reference',
        'description',
        'currency',
        'status',
        'external_idempotency_key',
        'posted_by_user_id',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'posted_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLineModel::class, 'journal_id');
    }
}
