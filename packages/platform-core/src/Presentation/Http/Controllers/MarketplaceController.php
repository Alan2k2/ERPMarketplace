<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Nubicus\PlatformCore\Application\UseCases\InstallApplication;
use Nubicus\PlatformCore\Application\UseCases\ManageApplicationLifecycle;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\ApplicationModel;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Entitlement;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantApplication;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;
use Nubicus\PlatformCore\Infrastructure\Security\IdempotencyGuard;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class MarketplaceController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
        private readonly AppRegistry $registry,
        private readonly InstallApplication $installApp,
        private readonly ManageApplicationLifecycle $lifecycle,
        private readonly IdempotencyGuard $idempotency,
    ) {}

    public function index(): JsonResponse
    {
        $ctx = $this->holder->get();
        $this->registry->syncCatalogue();

        $apps = ApplicationModel::query()->orderBy('id')->get();

        $entitlements = Entitlement::query()
            ->where('tenant_id', $ctx->tenantId)
            ->get()
            ->keyBy('app_slug');

        $installations = TenantApplication::query()
            ->where('tenant_id', $ctx->tenantId)
            ->get()
            ->keyBy('app_slug');

        return response()->json([
            'apps' => $apps->map(function (ApplicationModel $app) use ($entitlements, $installations): array {
                $ent = $entitlements->get($app->slug);
                $inst = $installations->get($app->slug);

                return [
                    'slug' => $app->slug,
                    'name' => $app->name,
                    'sku' => $app->sku,
                    'description' => $app->description,
                    'entry' => $app->entry_path,
                    'latest_version' => $app->latest_version,
                    'manifest' => $app->manifest_json,
                    'entitled' => $ent !== null && $ent->status === 'active',
                    'installation_status' => $inst?->status ?? 'not_installed',
                    'installed_version' => $inst?->installed_version,
                    'last_error' => $inst?->last_error,
                ];
            })->values(),
        ]);
    }

    public function entitle(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();
        $manifest = $this->registry->getManifest($slug);

        if ($manifest === null) {
            return response()->json([
                'error' => 'unknown_app',
                'message' => "Application '{$slug}' does not exist in the marketplace catalogue.",
            ], 404);
        }

        Entitlement::query()->updateOrCreate(
            ['tenant_id' => $ctx->tenantId, 'app_slug' => $slug],
            ['status' => 'active', 'granted_at' => now('UTC'), 'expires_at' => null]
        );

        return response()->json([
            'app_slug' => $slug,
            'entitled' => true,
        ]);
    }

    public function install(Request $request, string $slug): JsonResponse
    {
        $ctx = $this->holder->get();

        return $this->idempotency->execute(
            tenantId: $ctx->tenantId,
            actorUserId: $ctx->userId,
            action: "app.install:{$slug}",
            key: $request->header('Idempotency-Key'),
            payload: ['slug' => $slug],
            operation: function () use ($ctx, $slug): array {
                try {
                    $installation = $this->installApp->execute($ctx, $slug);

                    return [
                        'status' => 200,
                        'body' => [
                            'app_slug' => $installation->app_slug,
                            'status' => $installation->status,
                            'installed_version' => $installation->installed_version,
                            'provisioning' => $installation->provisioning_state_json,
                        ],
                    ];
                } catch (DomainException $e) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => 'install_rejected',
                            'message' => $e->getMessage(),
                        ],
                    ];
                }
            }
        );
    }

    public function disable(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();

        try {
            $installation = $this->lifecycle->disable($ctx, $slug);

            return response()->json([
                'app_slug' => $installation->app_slug,
                'status' => $installation->status,
            ]);
        } catch (DomainException $e) {
            return response()->json(['error' => 'disable_rejected', 'message' => $e->getMessage()], 422);
        }
    }

    public function activate(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();

        try {
            $installation = $this->lifecycle->activate($ctx, $slug);

            return response()->json([
                'app_slug' => $installation->app_slug,
                'status' => $installation->status,
            ]);
        } catch (DomainException $e) {
            return response()->json(['error' => 'activate_rejected', 'message' => $e->getMessage()], 422);
        }
    }

    public function uninstall(string $slug): JsonResponse
    {
        $ctx = $this->holder->get();

        try {
            $installation = $this->lifecycle->uninstall($ctx, $slug);

            return response()->json([
                'app_slug' => $installation->app_slug,
                'status' => $installation->status,
                'data_preserved' => true,
            ]);
        } catch (DomainException $e) {
            return response()->json(['error' => 'uninstall_rejected', 'message' => $e->getMessage()], 422);
        }
    }

    public function bulkUninstall(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'slugs' => ['sometimes', 'array'],
            'slugs.*' => ['string', 'max:64'],
            'all' => ['sometimes', 'boolean'],
        ]);

        if ((bool) ($validated['all'] ?? false)) {
            $slugs = TenantApplication::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('app_slug', '!=', 'platform-core')
                ->whereIn('status', ['active', 'disabled'])
                ->pluck('app_slug')
                ->all();
        } else {
            $slugs = array_values(array_filter(
                array_unique($validated['slugs'] ?? []),
                fn (string $s): bool => $s !== 'platform-core'
            ));
        }

        $uninstalled = [];
        $skipped = [];

        foreach ($slugs as $slug) {
            $inst = TenantApplication::query()
                ->where('tenant_id', $ctx->tenantId)
                ->where('app_slug', $slug)
                ->first();

            if ($inst === null || ! in_array($inst->status, ['active', 'disabled'], true)) {
                $skipped[] = $slug;
                continue;
            }

            try {
                if ($inst->status === 'active') {
                    $this->lifecycle->disable($ctx, $slug);
                }
                $this->lifecycle->uninstall($ctx, $slug);
                $uninstalled[] = $slug;
            } catch (DomainException $e) {
                $skipped[] = $slug;
            }
        }

        return response()->json([
            'uninstalled_count' => count($uninstalled),
            'uninstalled' => $uninstalled,
            'skipped' => $skipped,
            'data_preserved' => true,
        ]);
    }
}
