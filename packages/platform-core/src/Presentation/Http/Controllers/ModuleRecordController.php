<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Domain\Catalogue\MasterCatalogue150;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\ModuleRecord;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ModuleRecordController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly AuditLogger $audit,
    ) {}

    public function index(string $num): JsonResponse
    {
        $ctx = $this->holder->get();
        $module = collect(MasterCatalogue150::all())->firstWhere('num', $num);

        if ($module === null) {
            return response()->json(['error' => 'unknown_module', 'message' => "Module #{$num} not found."], 404);
        }

        if ($blocked = $this->ensureParentAppActive($ctx->tenantId, $module)) {
            return $blocked;
        }

        $records = ModuleRecord::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('module_num', $num)
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $totalAmount = '0.0000';
        $openCount = 0;
        $completedCount = 0;

        foreach ($records as $r) {
            $totalAmount = bcadd($totalAmount, number_format((float) $r->amount, 4, '.', ''), 4);
            if ($r->status === 'completed') {
                $completedCount++;
            } elseif ($r->status !== 'cancelled') {
                $openCount++;
            }
        }

        return response()->json([
            'module' => $module,
            'summary' => [
                'total_records' => $records->count(),
                'open_records' => $openCount,
                'completed_records' => $completedCount,
                'total_amount' => $totalAmount,
            ],
            'data' => $records,
        ]);
    }

    public function store(Request $request, string $num): JsonResponse
    {
        $ctx = $this->holder->get();
        $module = collect(MasterCatalogue150::all())->firstWhere('num', $num);

        if ($module === null) {
            return response()->json(['error' => 'unknown_module', 'message' => "Module #{$num} not found."], 404);
        }

        if ($blocked = $this->ensureParentAppActive($ctx->tenantId, $module)) {
            return $blocked;
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'quantity' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $count = ModuleRecord::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('module_num', $num)
            ->count();

        $ref = sprintf('M%s-%05d', $num, $count + 1);

        $record = ModuleRecord::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'module_num' => $num,
            'reference_code' => $ref,
            'title' => $validated['title'],
            'counterparty' => $validated['counterparty'] ?? null,
            'category' => $validated['category'] ?? null,
            'amount' => number_format((float) ($validated['amount'] ?? 0), 4, '.', ''),
            'quantity' => number_format((float) ($validated['quantity'] ?? 1), 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'target_date' => $validated['target_date'] ?? null,
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'draft',
            'notes' => $validated['notes'] ?? null,
            'created_by_user_id' => $ctx->userId,
        ]);

        $this->audit->record(
            tenantId: $ctx->tenantId,
            companyId: $ctx->companyId,
            actorUserId: $ctx->userId,
            action: "module.{$num}.create",
            outcome: 'allowed',
            resourceType: 'module_record',
            resourceId: (string) $record->id,
            correlationId: $ctx->correlationId,
            metadata: ['module_name' => $module['name'], 'ref' => $ref],
        );

        return response()->json(['data' => $record], 201);
    }

    public function updateStatus(Request $request, string $num, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $module = collect(MasterCatalogue150::all())->firstWhere('num', $num);
        if ($module !== null && ($blocked = $this->ensureParentAppActive($ctx->tenantId, $module))) {
            return $blocked;
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'submitted', 'approved', 'completed', 'cancelled'])],
        ]);

        $record = ModuleRecord::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('module_num', $num)
            ->where('id', $id)
            ->firstOrFail();

        $record->update(['status' => $validated['status']]);

        $this->audit->record(
            tenantId: $ctx->tenantId,
            companyId: $ctx->companyId,
            actorUserId: $ctx->userId,
            action: "module.{$num}.status",
            outcome: 'allowed',
            resourceType: 'module_record',
            resourceId: (string) $record->id,
            correlationId: $ctx->correlationId,
            metadata: ['status' => $validated['status']],
        );

        return response()->json(['data' => $record->refresh()]);
    }

    /**
     * Only platform-core sub-modules are active by default; all other sub-modules
     * require their parent application to be installed and active for the tenant.
     *
     * @param  array<string, mixed>  $module
     */
    private function ensureParentAppActive(int $tenantId, array $module): ?JsonResponse
    {
        $slug = (string) ($module['app_slug'] ?? 'platform-core');
        if ($slug === 'platform-core') {
            return null;
        }

        $isActive = TenantApplication::query()
            ->where('tenant_id', $tenantId)
            ->where('app_slug', $slug)
            ->where('status', 'active')
            ->exists();

        if (! $isActive) {
            return response()->json([
                'error' => 'parent_app_not_installed',
                'app_slug' => $slug,
                'message' => "Install and activate '{$slug}' from the Marketplace to unlock this sub-module.",
            ], 403);
        }

        return null;
    }
}
