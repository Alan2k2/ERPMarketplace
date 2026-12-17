<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class VerticalActivationModel extends Model
{
    protected $table = 'vertical_activations';

    protected $fillable = ['tenant_id', 'bundle_slug', 'status', 'config_json', 'activated_at'];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'activated_at' => 'datetime',
        ];
    }
}
