<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * SRA.pdf Page 10: API Resources must not trigger queries; use whenLoaded & whenCounted.
 */
final class JournalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'journal_number' => $this->journal_number,
            'entry_date' => is_string($this->entry_date) ? $this->entry_date : $this->entry_date?->format('Y-m-d'),
            'reference' => $this->reference,
            'description' => $this->description,
            'currency' => $this->currency,
            'status' => $this->status,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'lines_count' => $this->whenCounted('lines'),
            'lines' => $this->whenLoaded('lines', function () {
                return $this->lines->map(fn ($line): array => [
                    'id' => $line->id,
                    'account_id' => $line->account_id,
                    'account' => $line->relationLoaded('account') && $line->account !== null
                        ? [
                            'id' => $line->account->id,
                            'code' => $line->account->code,
                            'name' => $line->account->name,
                            'type' => $line->account->type,
                        ]
                        : null,
                    'description' => $line->description,
                    'debit' => (string) $line->debit,
                    'credit' => (string) $line->credit,
                ])->values();
            }),
        ];
    }
}
