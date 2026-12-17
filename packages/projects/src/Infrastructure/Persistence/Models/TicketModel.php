<?php

declare(strict_types=1);

namespace Nubicus\Projects\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class TicketModel extends Model
{
    protected $table = 'prj_tickets';

    protected $fillable = [
        'tenant_id', 'company_id', 'ticket_number', 'subject',
        'priority', 'sla_hours', 'status', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }
}
