<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class CountryPackModel extends Model
{
    protected $table = 'vertical_country_packs';

    protected $fillable = [
        'tenant_id', 'company_id', 'country_code', 'tax_regime',
        'default_tax_rate', 'currency', 'fiscal_start_month',
    ];
}
