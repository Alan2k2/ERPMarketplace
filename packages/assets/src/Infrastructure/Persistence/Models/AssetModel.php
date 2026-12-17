<?php

declare(strict_types=1);

namespace Nubicus\Assets\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class AssetModel extends Model
{
    protected $table = 'ast_assets';

    protected $fillable = [
        'tenant_id', 'company_id', 'asset_tag', 'name', 'category',
        'acquisition_cost', 'accumulated_depreciation', 'annual_depreciation_rate',
        'currency', 'status',
    ];
}
