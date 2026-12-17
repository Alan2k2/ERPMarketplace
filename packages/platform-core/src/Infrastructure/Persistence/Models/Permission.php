<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = [
        'app_slug',
        'key',
        'description',
    ];
}
