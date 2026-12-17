<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Tenant extends Model
{
    protected $table = 'tenants';

    protected $fillable = [
        'slug',
        'name',
        'status',
        'timezone',
        'currency',
    ];

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'tenant_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantUser::class, 'tenant_id');
    }

    public function installations(): HasMany
    {
        return $this->hasMany(TenantApplication::class, 'tenant_id');
    }
}
