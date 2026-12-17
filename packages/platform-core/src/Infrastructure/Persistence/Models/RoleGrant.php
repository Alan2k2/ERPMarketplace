<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RoleGrant extends Model
{
    protected $table = 'role_grants';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'role_id',
        'company_id',
        'branch_id',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
