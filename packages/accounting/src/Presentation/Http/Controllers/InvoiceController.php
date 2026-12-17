<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\Accounting\Infrastructure\Persistence\Models\InvoiceModel;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

/**
 * Accounts Receivable (Customer Invoices) & Accounts Payable (Vendor Bills)
 * with automatic balanced double-entry journal posting on issue and payment.
 */
final class InvoiceController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly TransactionManager $tx,
        private readonly PostJournal $postJournal,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $type = $request->query('type');

        $q = InvoiceModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id');

        if (in_array($type, ['receivable', 'payable'], true)) {
            $q->where('invoice_type', $type);
        }

        return response()->json(['data' => $q->limit(100)->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'invoice_type' => ['required', Rule::in(['receivable', 'payable'])],
            'party_name' => ['required', 'string', 'max:160'],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
            'subtotal' => ['required', 'numeric', 'gt:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $invoice = $this->tx->run(function () use ($ctx, $validated): InvoiceModel {
            $isAr = $validated['invoice_type'] === 'receivable';
            $prefix = $isAr ? 'INV' : 'BILL';

            $count = InvoiceModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('invoice_type', $validated['invoice_type'])
                ->count();

            $subtotal = number_format((float) $validated['subtotal'], 4, '.', '');
            $tax = number_format((float) ($validated['tax_amount'] ?? 0), 4, '.', '');
            $total = bcadd($subtotal, $tax, 4);
            $currency = strtoupper($validated['currency'] ?? 'USD');
            $number = sprintf('%s-%06d', $prefix, $count + 1);

            $debitCode = $isAr ? '1100' : '5000';
            $creditCode = $isAr ? '4000' : '2000';

            $debitAcc = AccountModel::query()->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('code', $debitCode)->first();
            $creditAcc = AccountModel::query()->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('code', $creditCode)->first();

            $journalId = null;
            if ($debitAcc !== null && $creditAcc !== null) {
                $journalId = $this->postJournal->execute(new PostJournalCommand(
                    tenantId: $ctx->tenantId,
                    companyId: $ctx->companyId,
                    entryDate: $validated['issue_date'],
                    description: ($isAr ? 'Customer Invoice ' : 'Vendor Bill ')."#{$number} — {$validated['party_name']}",
                    currency: $currency,
                    lines: [
                        new JournalLineInput((int) $debitAcc->id, $total, '0.0000', $number),
                        new JournalLineInput((int) $creditAcc->id, '0.0000', $total, $number),
                    ],
                    reference: $number,
                    postedByUserId: $ctx->userId,
                    correlationId: $ctx->correlationId,
                ));
            }

            return InvoiceModel::query()->create([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'invoice_type' => $validated['invoice_type'],
                'invoice_number' => $number,
                'party_name' => $validated['party_name'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'currency' => $currency,
                'status' => 'issued',
                'journal_id' => $journalId,
            ]);
        });

        return response()->json(['data' => $invoice], 201);
    }

    public function markPaid(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        $invoice = $this->tx->run(function () use ($ctx, $id): InvoiceModel {
            $inv = InvoiceModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($inv->status === 'paid') {
                return $inv;
            }

            $isAr = $inv->invoice_type === 'receivable';
            $debitCode = $isAr ? '1000' : '2000';
            $creditCode = $isAr ? '1100' : '1000';

            $debitAcc = AccountModel::query()->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('code', $debitCode)->first();
            $creditAcc = AccountModel::query()->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('code', $creditCode)->first();

            if ($debitAcc !== null && $creditAcc !== null) {
                $total = number_format((float) $inv->total_amount, 4, '.', '');
                $this->postJournal->execute(new PostJournalCommand(
                    tenantId: $ctx->tenantId,
                    companyId: $ctx->companyId,
                    entryDate: Carbon::now('UTC')->format('Y-m-d'),
                    description: "Payment settlement for {$inv->invoice_number} ({$inv->party_name})",
                    currency: $inv->currency,
                    lines: [
                        new JournalLineInput((int) $debitAcc->id, $total, '0.0000', "Payment {$inv->invoice_number}"),
                        new JournalLineInput((int) $creditAcc->id, '0.0000', $total, "Payment {$inv->invoice_number}"),
                    ],
                    reference: "PAY-{$inv->invoice_number}",
                    postedByUserId: $ctx->userId,
                    correlationId: $ctx->correlationId,
                ));
            }

            $inv->update([
                'status' => 'paid',
                'paid_at' => Carbon::now('UTC'),
            ]);

            return $inv->refresh();
        });

        return response()->json(['data' => $invoice]);
    }
}
