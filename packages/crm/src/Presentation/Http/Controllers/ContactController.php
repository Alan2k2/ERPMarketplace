<?php

declare(strict_types=1);

namespace Nubicus\Crm\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Nubicus\Crm\Infrastructure\Persistence\Models\ContactModel;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ContactController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $size = min(max((int) $request->integer('size', 25), 1), 100);

        $contacts = ContactModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->select(['id', 'name', 'email', 'phone', 'organization', 'status', 'created_at'])
            ->orderByDesc('id')
            ->cursorPaginate($size);

        return response()->json($contacts);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:150'],
        ]);

        $contact = ContactModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'organization' => $validated['organization'] ?? null,
            'status' => 'active',
        ]);

        return response()->json(['data' => $contact], 201);
    }
}
