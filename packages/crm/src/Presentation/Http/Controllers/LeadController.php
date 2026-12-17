<?php

declare(strict_types=1);

namespace Nubicus\Crm\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\Crm\Infrastructure\Persistence\Models\ContactModel;
use Nubicus\Crm\Infrastructure\Persistence\Models\DealModel;
use Nubicus\Crm\Infrastructure\Persistence\Models\LeadModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class LeadController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $leads = LeadModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'tenant_id', 'company_id', 'contact_id', 'title', 'source', 'status', 'estimated_value', 'currency', 'created_at'])
            ->with([
                'contact' => fn ($q) => $q
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId)
                    ->select(['id', 'name', 'email', 'organization']),
            ])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($leads);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'contact_id' => ['nullable', 'integer'],
            'source' => ['sometimes', 'string', 'max:64'],
            'status' => ['sometimes', Rule::in(['new', 'contacted', 'qualified', 'disqualified'])],
            'estimated_value' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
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

        $lead = LeadModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'contact_id' => $validated['contact_id'] ?? null,
            'title' => $validated['title'],
            'source' => $validated['source'] ?? 'direct',
            'status' => $validated['status'] ?? 'new',
            'estimated_value' => number_format((float) ($validated['estimated_value'] ?? 0), 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
        ]);

        return response()->json(['data' => $lead], 201);
    }

    public function convertToDeal(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $lead = LeadModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->firstOrFail();

        $lead->update(['status' => 'qualified']);

        $deal = DealModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'contact_id' => $lead->contact_id,
            'lead_id' => $lead->id,
            'title' => $lead->title,
            'stage' => 'proposal',
            'amount' => $lead->estimated_value,
            'currency' => $lead->currency,
        ]);

        return response()->json(['data' => $deal], 201);
    }
}
