<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Registry;

use InvalidArgumentException;

final class ManifestValidator
{
    /**
     * Validate a single application manifest schema.
     *
     * @param  array<string, mixed>  $manifest
     */
    public function validateManifest(array $manifest): void
    {
        $requiredStrings = ['id', 'name', 'version', 'sku', 'entry'];
        foreach ($requiredStrings as $field) {
            if (! isset($manifest[$field]) || ! is_string($manifest[$field]) || trim($manifest[$field]) === '') {
                throw new InvalidArgumentException("Manifest is missing required string field: {$field}");
            }
        }

        if (! preg_match('/^[a-z0-9\-]+$/', $manifest['id'])) {
            throw new InvalidArgumentException("Invalid manifest id: {$manifest['id']}");
        }

        if (! preg_match('/^\d+\.\d+\.\d+$/', $manifest['version'])) {
            throw new InvalidArgumentException("Manifest version must be semantic (X.Y.Z): {$manifest['version']}");
        }

        foreach (['provides', 'optionalIntegrations', 'permissions'] as $listField) {
            if (isset($manifest[$listField]) && ! is_array($manifest[$listField])) {
                throw new InvalidArgumentException("Manifest field {$listField} must be a list.");
            }
        }

        if (isset($manifest['requires']) && ! is_array($manifest['requires'])) {
            throw new InvalidArgumentException('Manifest field requires must be an associative map.');
        }
    }

    /**
     * Validate that the dependency graph across all manifests is acyclic (DAG).
     *
     * @param  array<string, array<string, mixed>>  $manifestsById
     */
    public function assertAcyclic(array $manifestsById): void
    {
        $visiting = [];
        $visited = [];

        $visit = function (string $id) use (&$visit, &$visiting, &$visited, $manifestsById): void {
            if (isset($visited[$id])) {
                return;
            }
            if (isset($visiting[$id])) {
                throw new InvalidArgumentException("Cyclic dependency detected involving application: {$id}");
            }

            $visiting[$id] = true;
            $requires = $manifestsById[$id]['requires'] ?? [];

            foreach (array_keys($requires) as $depId) {
                if (! isset($manifestsById[$depId])) {
                    throw new InvalidArgumentException("Application {$id} requires unknown application: {$depId}");
                }
                $visit($depId);
            }

            unset($visiting[$id]);
            $visited[$id] = true;
        };

        foreach (array_keys($manifestsById) as $id) {
            $visit($id);
        }
    }

    /**
     * Simple semver constraint check (supports ^X.Y, ^X.Y.Z, or exact X.Y.Z).
     */
    public function satisfiesConstraint(string $installedVersion, string $constraint): bool
    {
        $constraint = trim($constraint);
        if (str_starts_with($constraint, '^')) {
            $min = substr($constraint, 1);
            $minParts = array_map('intval', explode('.', $min));
            $instParts = array_map('intval', explode('.', $installedVersion));

            $minMajor = $minParts[0] ?? 0;
            $minMinor = $minParts[1] ?? 0;
            $minPatch = $minParts[2] ?? 0;

            $instMajor = $instParts[0] ?? 0;
            $instMinor = $instParts[1] ?? 0;
            $instPatch = $instParts[2] ?? 0;

            if ($instMajor !== $minMajor) {
                return false;
            }

            return version_compare("{$instMajor}.{$instMinor}.{$instPatch}", "{$minMajor}.{$minMinor}.{$minPatch}", '>=');
        }

        return $installedVersion === $constraint;
    }
}
