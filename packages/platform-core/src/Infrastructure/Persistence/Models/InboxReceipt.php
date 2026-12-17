<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class InboxReceipt extends Model
{
    protected $table = 'inbox_receipts';

    protected $fillable = [
        'tenant_id',
        'consumer',
        'event_id',
        'status',
        'processed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }
}
