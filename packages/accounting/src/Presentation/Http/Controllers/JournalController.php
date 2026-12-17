<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\Queries\JournalList;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;
use Nubicus\Accounting\Presentation\Http\Resources\JournalResource;
use Nubicus\PlatformCore\Infrastructure\Security\IdempotencyGuard;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class JournalController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly JournalList $journalList,
        private readonly PostJournal $postJournal,
        private readonly IdempotencyGuard $idempotency,
    ) {}

    public function index(Request $request)
    {
        $ctx = $this->holder->get();
        $size = (int) $request->integer('size', 25);

        $page = $this->journalList->page($ctx->toReadScope(), $size);

        return JournalResource::collection($page);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:255'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'reference' => ['nullable', 'string', 'max:120'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        return $this->idempotency->execute(
            tenantId: $ctx->tenantId,
            actorUserId: $ctx->userId,
            action: 'accounting.journal.post',
            key: $idempotencyKey,
            payload: $validated,
            operation: function () use ($ctx, $validated, $idempotencyKey): array {
                try {
                    $lines = array_map(
                        fn (array $l): JournalLineInput => new JournalLineInput(
                            accountId: (int) $l['account_id'],
                            debit: number_format((float) $l['debit'], 4, '.', ''),
                            credit: number_format((float) $l['credit'], 4, '.', ''),
                            description: $l['description'] ?? null,
                        ),
                        $validated['lines']
                    );

                    $journalId = $this->postJournal->execute(new PostJournalCommand(
                        tenantId: $ctx->tenantId,
                        companyId: $ctx->companyId,
                        entryDate: $validated['entry_date'],
                        description: $validated['description'],
                        currency: $validated['currency'] ?? 'USD',
                        lines: $lines,
                        reference: $validated['reference'] ?? null,
                        externalIdempotencyKey: $idempotencyKey,
                        postedByUserId: $ctx->userId,
                        correlationId: $ctx->correlationId,
                    ));

                    $journal = JournalModel::query()
                        ->where('tenant_id', $ctx->tenantId)
                        ->where('company_id', $ctx->companyId)
                        ->with([
                            'lines' => fn ($q) => $q
                                ->where('tenant_id', $ctx->tenantId)
                                ->where('company_id', $ctx->companyId)
                                ->with([
                                    'account' => fn ($aq) => $aq
                                        ->where('tenant_id', $ctx->tenantId)
                                        ->where('company_id', $ctx->companyId)
                                        ->select(['id', 'tenant_id', 'company_id', 'code', 'name', 'type']),
                                ]),
                        ])
                        ->withCount('lines')
                        ->findOrFail($journalId);

                    return [
                        'status' => 201,
                        'body' => [
                            'data' => (new JournalResource($journal))->resolve(),
                        ],
                    ];
                } catch (DomainException $e) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => 'journal_invariant_violation',
                            'message' => $e->getMessage(),
                        ],
                    ];
                }
            }
        );
    }

    /**
     * SRA.pdf Page 15: Document reversals without deleting immutable posted ledger rows.
     */
    public function reverse(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        $original = JournalModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->with(['lines' => fn ($q) => $q->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)])
            ->findOrFail($id);

        $reversedLines = $original->lines->map(fn ($l): JournalLineInput => new JournalLineInput(
            accountId: (int) $l->account_id,
            debit: number_format((float) $l->credit, 4, '.', ''),
            credit: number_format((float) $l->debit, 4, '.', ''),
            description: "Reversal of {$original->journal_number}",
        ))->all();

        $revId = $this->postJournal->execute(new PostJournalCommand(
            tenantId: $ctx->tenantId,
            companyId: $ctx->companyId,
            entryDate: now('UTC')->format('Y-m-d'),
            description: "Reversal of {$original->journal_number}: {$original->description}",
            currency: $original->currency,
            lines: $reversedLines,
            reference: "REV-{$original->journal_number}",
            externalIdempotencyKey: "reverse:{$original->id}",
            postedByUserId: $ctx->userId,
            correlationId: $ctx->correlationId,
        ));

        return response()->json(['data' => ['reversing_journal_id' => $revId, 'reversed_number' => $original->journal_number]], 201);
    }

    /**
     * SRA.pdf Page 15 & 17: Posted journals are immutable; editing or deleting is forbidden.
     */
    public function immutableError(): JsonResponse
    {
        return response()->json([
            'error' => 'immutable_ledger',
            'message' => 'Posted journal entries are immutable. Create a reversing journal entry instead.',
        ], 409);
    }
}
