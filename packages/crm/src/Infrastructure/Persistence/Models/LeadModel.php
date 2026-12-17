<?php

declare(strict_types=1);

namespace Nubicus\Crm\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class LeadModel extends Model
{
    protected $table = 'crm_leads';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'contact_id',
        'title',
        'source',
        'status',
        'estimated_value',
        'currency',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactModel::class, 'contact_id');
    }
}
