<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class VerticalRecordModel extends Model
{
    protected $table = 'vertical_records';

    protected $fillable = [
        'tenant_id', 'company_id', 'bundle_slug', 'record_type', 'reference_code',
        'title', 'party_name', 'amount', 'currency', 'status', 'attributes_json',
    ];

    protected function casts(): array
    {
        return [
            'attributes_json' => 'array',
        ];
    }
}
