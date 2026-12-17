<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Presentation\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Application\UseCases\InstallApplication;
use Nubicus\PlatformCore\Domain\Contracts\AuditLogger;
use Nubicus\PlatformCore\Domain\Contracts\Outbox;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;
use Nubicus\Verticals\Domain\VerticalCatalogue;
use Nubicus\Verticals\Infrastructure\Persistence\Models\CountryPackModel;
use Nubicus\Verticals\Infrastructure\Persistence\Models\PosSaleModel;
use Nubicus\Verticals\Infrastructure\Persistence\Models\VerticalActivationModel;
use Nubicus\Verticals\Infrastructure\Persistence\Models\VerticalRecordModel;

final class VerticalsController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly InstallApplication $installApp,
        private readonly TransactionManager $tx,
        private readonly Outbox $outbox,
        private readonly AuditLogger $audit,
    ) {}

    public function bundles(): JsonResponse
    {
        $ctx = $this->holder->get();
        $activeSlugs = VerticalActivationModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('status', 'active')
            ->pluck('bundle_slug')
            ->all();

        $bundles = array_map(function (array $b) use ($activeSlugs): array {
            $b['activated'] = in_array($b['slug'], $activeSlugs, true);

            return $b;
        }, VerticalCatalogue::bundles());

        return response()->json([
            'bundles' => $bundles,
            'country_packs' => VerticalCatalogue::countryPacks(),
            'active_country_pack' => CountryPackModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->first(),
            'master_catalogue' => VerticalCatalogue::masterModuleFamilies(),
        ]);
    }

    /**
     * One-click Industry Bundle activation: entitles & installs all required shared packages,
     * then records vertical activation without forking core business logic.
     */
    public function activateBundle(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $bundle = collect(VerticalCatalogue::bundles())->firstWhere('slug', $slug);

        if ($bundle === null) {
            return response()->json(['error' => 'unknown_bundle', 'message' => "Unknown industry bundle: {$slug}"], 404);
        }

        $installedApps = [];
        foreach ($bundle['required_apps'] as $appSlug) {
            Entitlement::query()->updateOrCreate(
                ['tenant_id' => $ctx->tenantId, 'app_slug' => $appSlug],
                ['status' => 'active', 'granted_at' => Carbon::now('UTC'), 'expires_at' => null]
            );
            $this->installApp->execute($ctx, $appSlug);
            $installedApps[] = $appSlug;
        }

        $activation = VerticalActivationModel::query()->updateOrCreate(
            ['tenant_id' => $ctx->tenantId, 'bundle_slug' => $slug],
            [
                'status' => 'active',
                'config_json' => ['extensions' => $bundle['extensions']],
                'activated_at' => Carbon::now('UTC'),
            ]
        );

        $this->audit->record(
            tenantId: $ctx->tenantId,
            companyId: $ctx->companyId,
            actorUserId: $ctx->userId,
            action: 'vertical.bundle.activate',
            outcome: 'allowed',
            capability: 'verticals.bundle.activate',
            resourceType: 'vertical_bundle',
            resourceId: $slug,
            correlationId: $ctx->correlationId,
            metadata: ['installed_apps' => $installedApps],
        );

        return response()->json([
            'bundle_slug' => $slug,
            'status' => $activation->status,
            'installed_apps' => $installedApps,
        ]);
    }

    public function setCountryPack(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'country_code' => ['required', 'string', 'max:8'],
        ]);

        $packDef = collect(VerticalCatalogue::countryPacks())
            ->firstWhere('country_code', strtoupper($validated['country_code']));

        if ($packDef === null) {
            return response()->json(['error' => 'unknown_country_pack', 'message' => 'Unsupported country pack.'], 422);
        }

        $pack = CountryPackModel::query()->updateOrCreate(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId],
            [
                'country_code' => $packDef['country_code'],
                'tax_regime' => $packDef['tax_regime'],
                'default_tax_rate' => $packDef['default_tax_rate'],
                'currency' => $packDef['currency'],
                'fiscal_start_month' => $packDef['fiscal_start_month'],
            ]
        );

        return response()->json(['data' => $pack]);
    }

    public function posSales(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = PosSaleModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function createPosSale(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'customer_name' => ['sometimes', 'string', 'max:120'],
            'payment_method' => ['sometimes', Rule::in(['cash', 'card', 'upi'])],
            'subtotal' => ['required', 'numeric', 'gt:0'],
            'items' => ['sometimes', 'array'],
        ]);

        $sale = $this->tx->run(function () use ($ctx, $validated): PosSaleModel {
            $pack = CountryPackModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->first();

            $taxRate = $pack !== null ? (string) $pack->default_tax_rate : '0';
            $currency = $pack?->currency ?? 'USD';

            $subtotal = number_format((float) $validated['subtotal'], 4, '.', '');
            $taxAmount = bcmul($subtotal, bcdiv($taxRate, '100', 6), 4);
            $total = bcadd($subtotal, $taxAmount, 4);

            $count = PosSaleModel::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->count();

            $sale = PosSaleModel::query()->create([
                'tenant_id' => $ctx->tenantId,
                'company_id' => $ctx->companyId,
                'receipt_number' => sprintf('POS-%06d', $count + 1),
                'customer_name' => $validated['customer_name'] ?? 'Walk-in Customer',
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'currency' => $currency,
                'items_json' => $validated['items'] ?? [],
                'cashier_user_id' => $ctx->userId,
                'completed_at' => Carbon::now('UTC'),
            ]);

            $this->outbox->record(new DomainEvent(
                eventId: (string) Str::uuid(),
                tenantId: $ctx->tenantId,
                companyId: $ctx->companyId,
                type: 'pos.sale.completed.v1',
                schemaVersion: 'v1',
                payload: [
                    'sale_id' => $sale->id,
                    'receipt_number' => $sale->receipt_number,
                    'total_amount' => (string) $sale->total_amount,
                    'currency' => $sale->currency,
                    'actor_user_id' => $ctx->userId,
                ],
                occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
                correlationId: $ctx->correlationId,
            ));

            return $sale;
        });

        return response()->json(['data' => $sale], 201);
    }

    public function records(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = VerticalRecordModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('bundle_slug', $slug)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeRecord(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'record_type' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:180'],
            'party_name' => ['nullable', 'string', 'max:150'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'status' => ['sometimes', 'string', 'max:32'],
            'attributes' => ['sometimes', 'array'],
        ]);

        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $slug) ?: 'VRT', 0, 3));
        $count = VerticalRecordModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('bundle_slug', $slug)
            ->count();

        $record = VerticalRecordModel::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'bundle_slug' => $slug,
            'record_type' => $validated['record_type'],
            'reference_code' => sprintf('%s-%05d', $prefix, $count + 1),
            'title' => $validated['title'],
            'party_name' => $validated['party_name'] ?? null,
            'amount' => number_format((float) ($validated['amount'] ?? 0), 4, '.', ''),
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'status' => $validated['status'] ?? 'open',
            'attributes_json' => $validated['attributes'] ?? [],
        ]);

        return response()->json(['data' => $record], 201);
    }

    public function updateRecordStatus(Request $request, string $slug, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:32'],
        ]);

        $record = VerticalRecordModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('bundle_slug', $slug)
            ->where('id', $id)
            ->firstOrFail();

        $record->update(['status' => $validated['status']]);

        return response()->json(['data' => $record->refresh()]);
    }

    /**
     * Daily POS Z-Report summary (receipt count, subtotal, tax collected, grand total).
     */
    public function posZReport(): JsonResponse
    {
        $ctx = $this->holder->get();
        $sales = PosSaleModel::query()
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->get();

        return response()->json([
            'data' => [
                'receipts_count' => $sales->count(),
                'subtotal' => number_format((float) $sales->sum(fn ($s) => (float) $s->subtotal), 2, '.', ''),
                'tax_collected' => number_format((float) $sales->sum(fn ($s) => (float) $s->tax_amount), 2, '.', ''),
                'grand_total' => number_format((float) $sales->sum(fn ($s) => (float) $s->total_amount), 2, '.', ''),
                'by_payment_method' => $sales->groupBy('payment_method')->map(fn ($g) => [
                    'count' => $g->count(),
                    'total' => round($g->sum(fn ($s) => (float) $s->total_amount), 2),
                ]),
            ],
        ]);
    }
}
