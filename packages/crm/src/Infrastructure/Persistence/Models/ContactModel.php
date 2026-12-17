<?php

declare(strict_types=1);

namespace Nubicus\Crm\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class ContactModel extends Model
{
    protected $table = 'crm_contacts';

    protected $fillable = [
        'tenant_id',
        'company_id',
        'name',
        'email',
        'phone',
        'organization',
        'status',
    ];
}
