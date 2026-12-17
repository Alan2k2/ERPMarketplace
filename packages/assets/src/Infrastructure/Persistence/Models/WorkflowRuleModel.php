<?php

declare(strict_types=1);

namespace Nubicus\Assets\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkflowRuleModel extends Model
{
    protected $table = 'wf_approval_rules';

    protected $fillable = [
        'tenant_id', 'company_id', 'domain', 'name', 'threshold_amount', 'approver_role_slug', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
