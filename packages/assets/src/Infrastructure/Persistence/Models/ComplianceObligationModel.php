<?php

declare(strict_types=1);

namespace Nubicus\Assets\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class ComplianceObligationModel extends Model
{
    protected $table = 'ast_compliance_obligations';

    protected $fillable = [
        'tenant_id', 'company_id', 'title', 'framework', 'due_date', 'risk_level', 'status',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
        ];
    }
}
