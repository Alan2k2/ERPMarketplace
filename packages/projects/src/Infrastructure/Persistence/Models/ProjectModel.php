<?php

declare(strict_types=1);

namespace Nubicus\Projects\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class ProjectModel extends Model
{
    protected $table = 'prj_projects';

    protected $fillable = [
        'tenant_id', 'company_id', 'code', 'name', 'client_name', 'budget', 'currency', 'status',
    ];
}
