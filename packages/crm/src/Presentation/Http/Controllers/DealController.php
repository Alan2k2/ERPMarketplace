<?php

declare(strict_types=1);

namespace Nubicus\Crm\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Crm\Application\UseCases\MarkDealWon;
use Nubicus\Crm\Infrastructure\Persistence\Models\ContactModel;
use Nubicus\Crm\Infrastructure\Persistence\Models\DealModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class DealController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly MarkDealWon $markDealWon,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $deals = DealModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select([
                'id', 'tenant_id', 'company_id', 'contact_id', 'lead_id',
                'title', 'stage', 'amount', 'currency', 'expected_close_date', 'won_at', 'created_at',
            ])
            ->with([
                'contact' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'name', 'email', 'organization']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($deals);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'contact_id' => ['nullable', 'integer'],
            'lead_id' => ['nullable', 'integer'],
            'stage' => ['sometimes', Rule::in(['prospecting', 'proposal', 'negotiation', 'lost'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'expected_close_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (! empty($validated['contact_id'])) {
            $exists = ContactModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('id', (int) $validated['contact_id'])
                ->exists();

            if (! $exists) {
                return response()->json([
                    'error' => 'invalid_contact',
                    'message' => 'Contact does not belong to the active tenant and company.',
                ], 422);
            }
        }

        $deal = DealModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'contact_id' => $validated['contact_id'] ?? null,
            'lead_id' => $validated['lead_id'] ?? null,
            'title' => $validated['title'],
            'stage' => $validated['stage'] ?? 'prospecting',
            'amount' => number_format((float) $validated['amount'], 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'expected_close_date' => $validated['expected_close_date'] ?? null,
        ]);

        return response()->json(['data' => $deal], 201);
    }

    public function win(int $id): JsonResponse
    {
        $ctx = $this->holder->get();

        try {
            $deal = $this->markDealWon->execute($ctx, $id);

            return response()->json(['data' => $deal]);
        } catch (DomainException $e) {
            return response()->json([
                'error' => 'deal_not_found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function updateStage(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['stage' => ['required', Rule::in(['prospecting', 'proposal', 'negotiation', 'lost'])]]);

        $deal = DealModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->firstOrFail();

        $deal->update(['stage' => $v['stage']]);

        return response()->json(['data' => $deal->refresh()]);
    }
}
