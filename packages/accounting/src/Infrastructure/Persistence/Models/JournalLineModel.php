<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class JournalLineModel extends Model
{
    protected $table = 'acc_lines';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'journal_id',
        'account_id',
        'description',
        'debit',
        'credit',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalModel::class, 'journal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountModel::class, 'account_id');
    }
}
