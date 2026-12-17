<?php

declare(strict_types=1);

namespace Nubicus\Crm\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DealModel extends Model
{
    protected $table = 'crm_deals';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'contact_id',
        'lead_id',
        'title',
        'stage',
        'amount',
        'currency',
        'expected_close_date',
        'won_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_close_date' => 'date:Y-m-d',
            'won_at' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactModel::class, 'contact_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadModel::class, 'lead_id');
    }
}
