<?php

declare(strict_types=1);

namespace Nubicus\Manufacturing\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class BomModel extends Model
{
    protected $table = 'mfg_boms';

    protected $fillable = [
        'tenant_id', 'company_id', 'bom_code', 'product_name',
        'revision', 'standard_cost', 'currency', 'components_json', 'status',
    ];

    protected function casts(): array
    {
        return [
            'components_json' => 'array',
        ];
    }
}
