<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class InvoiceModel extends Model
{
    protected $table = 'acc_invoices';

    protected $fillable = [
        'tenant_id', 'company_id', 'invoice_type', 'invoice_number', 'party_name',
        'issue_date', 'due_date', 'subtotal', 'tax_amount', 'total_amount',
        'currency', 'status', 'journal_id', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'paid_at' => 'datetime',
        ];
    }
}
