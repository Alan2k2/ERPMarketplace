<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Registry;

use Nubicus\PlatformCore\Domain\Contracts\AppProvisioner;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\ApplicationModel;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\AppVersion;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Permission;

final class AppRegistry
{
    /** @var array<string, array<string, mixed>> */
    private array $manifests = [];

    /** @var array<string, AppProvisioner> */
    private array $provisioners = [];

    public function __construct(
        private readonly ManifestValidator $validator,
    ) {}

    public function registerManifestFile(string $path): void
    {
        if (! is_file($path)) {
            return;
        }

        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $this->validator->validateManifest($decoded);
        $this->manifests[$decoded['id']] = $decoded;
    }

    public function registerProvisioner(AppProvisioner $provisioner): void
    {
        $this->provisioners[$provisioner->appSlug()] = $provisioner;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function allManifests(): array
    {
        $this->validator->assertAcyclic($this->manifests);

        return $this->manifests;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getManifest(string $slug): ?array
    {
        return $this->manifests[$slug] ?? null;
    }

    public function getProvisioner(string $slug): ?AppProvisioner
    {
        return $this->provisioners[$slug] ?? null;
    }

    /**
     * Sync registered first-party manifests into global applications, app_versions, and permissions tables.
     */
    public function syncCatalogue(): void
    {
        $manifests = $this->allManifests();

        foreach ($manifests as $slug => $manifest) {
            $app = ApplicationModel::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $manifest['name'],
                    'sku' => $manifest['sku'],
                    'description' => $manifest['description'] ?? null,
                    'entry_path' => $manifest['entry'],
                    'latest_version' => $manifest['version'],
                    'manifest_json' => $manifest,
                ]
            );

            AppVersion::query()->updateOrCreate(
                [
                    'application_id' => $app->id,
                    'version' => $manifest['version'],
                ],
                [
                    'manifest_json' => $manifest,
                    'is_active' => true,
                ]
            );

            foreach ($manifest['permissions'] ?? [] as $permKey) {
                Permission::query()->updateOrCreate(
                    ['key' => $permKey],
                    [
                        'app_slug' => $slug,
                        'description' => "Capability {$permKey} for {$manifest['name']}",
                    ]
                );
            }
        }
    }
}
