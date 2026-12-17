<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\Schema;
use Nubicus\PlatformCore\Infrastructure\Registry\AppRegistry;

final class DeveloperController
{
    public function __construct(private readonly AppRegistry $registry) {}

    /**
     * Public/authenticated telemetry intake for frontend runtime & React ErrorBoundary crashes.
     */
    public function logFrontendError(Request $request): JsonResponse
    {
        $v = $request->validate([
            'error_type' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:500'],
            'stack_trace' => ['nullable', 'string', 'max:4000'],
            'page_url' => ['nullable', 'string', 'max:300'],
            'component' => ['nullable', 'string', 'max:120'],
            'tenant_id' => ['nullable', 'integer'],
        ]);

        $id = DB::table('frontend_error_logs')->insertGetId([
            'tenant_id' => $v['tenant_id'] ?? null,
            'user_id' => $request->user()?->id,
            'error_type' => $v['error_type'] ?? 'runtime_error',
            'message' => $v['message'],
            'stack_trace' => $v['stack_trace'] ?? null,
            'page_url' => $v['page_url'] ?? null,
            'component' => $v['component'] ?? null,
            'browser_info' => substr((string) $request->userAgent(), 0, 250),
            'status' => 'open',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['id' => $id, 'logged' => true], 201);
    }

    public function overview(): JsonResponse
    {
        $apiRoutes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1'))
            ->count();

        $tables = Schema::getTables();
        $openErrors = Schema::hasTable('frontend_error_logs')
            ? DB::table('frontend_error_logs')->where('status', 'open')->count()
            : 0;
        $pendingOutbox = Schema::hasTable('outbox_events')
            ? DB::table('outbox_events')->where('status', 'pending')->count()
            : 0;
        $failedOutbox = Schema::hasTable('outbox_events')
            ? DB::table('outbox_events')->where('status', 'dead_letter')->count()
            : 0;

        $manifests = $this->registry->allManifests();

        return response()->json([
            'runtime' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'environment' => app()->environment(),
                'debug_mode' => (bool) config('app.debug'),
                'db_driver' => DB::connection()->getDriverName(),
                'db_database' => (string) config('database.connections.'.config('database.default').'.database'),
                'cache_driver' => (string) config('cache.default'),
                'queue_driver' => (string) config('queue.default'),
                'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
                'server_time_utc' => now('UTC')->toIso8601String(),
            ],
            'metrics' => [
                'packages_count' => count($manifests),
                'api_routes_count' => $apiRoutes,
                'db_tables_count' => count($tables),
                'open_frontend_errors' => $openErrors,
                'pending_outbox' => $pendingOutbox,
                'dead_letter_outbox' => $failedOutbox,
            ],
        ]);
    }

    public function routes(): JsonResponse
    {
        $routes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1'))
            ->map(function ($r): array {
                $uri = '/'.$r->uri();
                $segments = explode('/', ltrim($r->uri(), '/'));
                $group = $segments[2] ?? 'core';
                $methods = array_values(array_diff($r->methods(), ['HEAD']));

                return [
                    'methods' => $methods,
                    'uri' => $uri,
                    'group' => $group,
                    'action' => $r->getActionName(),
                    'middleware' => $r->gatherMiddleware(),
                ];
            })
            ->sortBy('uri')
            ->values();

        return response()->json([
            'total' => $routes->count(),
            'routes' => $routes,
        ]);
    }

    public function frontendErrors(): JsonResponse
    {
        $rows = DB::table('frontend_error_logs')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $rows,
            'open_count' => $rows->where('status', 'open')->count(),
        ]);
    }

    public function resolveFrontendError(int $id): JsonResponse
    {
        $updated = DB::table('frontend_error_logs')
            ->where('id', $id)
            ->update(['status' => 'resolved', 'updated_at' => now('UTC')]);

        if ($updated === 0) {
            return response()->json(['message' => 'Error log not found.'], 404);
        }

        return response()->json(['resolved' => true]);
    }

    public function clearResolvedErrors(): JsonResponse
    {
        $deleted = DB::table('frontend_error_logs')->where('status', 'resolved')->delete();

        return response()->json(['deleted' => $deleted]);
    }

    public function database(): JsonResponse
    {
        $rawTables = Schema::getTables();
        $tables = [];

        foreach ($rawTables as $t) {
            $name = is_array($t) ? ($t['name'] ?? '') : (string) $t;
            if ($name === '' || str_starts_with($name, 'sqlite_')) {
                continue;
            }
            $count = 0;
            try {
                $count = DB::table($name)->count();
            } catch (\Throwable) {
                $count = -1;
            }
            $tables[] = [
                'name' => $name,
                'rows' => $count,
            ];
        }

        usort($tables, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return response()->json([
            'connection' => [
                'default' => config('database.default'),
                'driver' => DB::connection()->getDriverName(),
                'database' => (string) config('database.connections.'.config('database.default').'.database'),
                'host' => (string) config('database.connections.'.config('database.default').'.host', 'local'),
            ],
            'tables' => $tables,
        ]);
    }

    public function inspectTable(string $table): JsonResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $table) || ! Schema::hasTable($table)) {
            return response()->json(['message' => 'Table not found.'], 404);
        }

        $columns = Schema::getColumns($table);
        $sample = DB::table($table)->limit(20)->get();

        return response()->json([
            'table' => $table,
            'columns' => $columns,
            'sample_rows' => $sample,
            'total_rows' => DB::table($table)->count(),
        ]);
    }

    public function runReadOnlyQuery(Request $request): JsonResponse
    {
        $v = $request->validate([
            'sql' => ['required', 'string', 'max:2000'],
        ]);

        $sql = trim($v['sql']);
        if (! preg_match('/^\s*SELECT\b/i', $sql)) {
            return response()->json(['message' => 'Only read-only SELECT queries are permitted in the SQL Explorer.'], 422);
        }

        if (preg_match('/\b(DROP|DELETE|UPDATE|INSERT|ALTER|TRUNCATE|REPLACE|CREATE|ATTACH|DETACH|PRAGMA|GRANT|REVOKE)\b/i', $sql)) {
            return response()->json(['message' => 'Mutating SQL statements are blocked for safety.'], 422);
        }

        $start = microtime(true);
        try {
            $rows = DB::select($sql);
            $elapsedMs = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'rows' => array_slice($rows, 0, 100),
                'count' => count($rows),
                'elapsed_ms' => $elapsedMs,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function runMigrations(): JsonResponse
    {
        Artisan::call('migrate', ['--force' => true]);

        return response()->json([
            'status' => 'migrated',
            'output' => trim(Artisan::output()),
        ]);
    }

    public function architecture(): JsonResponse
    {
        $manifests = $this->registry->allManifests();
        $packages = [];
        foreach ($manifests as $slug => $m) {
            $packages[] = [
                'id' => $m['id'] ?? $slug,
                'name' => $m['name'] ?? $slug,
                'sku' => $m['sku'] ?? 'N/A',
                'version' => $m['version'] ?? '1.0.0',
                'description' => $m['description'] ?? '',
                'entry' => $m['entry'] ?? null,
                'provides' => $m['provides'] ?? [],
                'optionalIntegrations' => $m['optionalIntegrations'] ?? [],
                'permissions' => $m['permissions'] ?? [],
            ];
        }

        return response()->json([
            'architecture_style' => 'Modular Monolith (Laravel 13 + First-Party Composer Path Packages + React 19 Lazy SPA)',
            'isolation_model' => 'Strict Tenant + Company Context Middleware + Model::preventLazyLoading(true)',
            'event_fabric' => 'Transactional Outbox / Idempotent Inbox Pattern',
            'packages' => $packages,
        ]);
    }

    public function settings(): JsonResponse
    {
        $this->seedDefaultSettingsIfEmpty();

        $rows = DB::table('system_settings')->orderBy('category')->orderBy('setting_key')->get();

        return response()->json(['data' => $rows]);
    }

    public function upsertSetting(Request $request): JsonResponse
    {
        $v = $request->validate([
            'setting_key' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'setting_value' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('system_settings')->updateOrInsert(
            ['setting_key' => trim($v['setting_key'])],
            [
                'category' => $v['category'] ?? 'architecture',
                'setting_value' => $v['setting_value'] ?? '',
                'description' => $v['description'] ?? null,
                'updated_by' => $request->user()?->id,
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return response()->json([
            'data' => DB::table('system_settings')->where('setting_key', trim($v['setting_key']))->first(),
        ]);
    }

    public function clearCache(): JsonResponse
    {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');

        return response()->json([
            'status' => 'cleared',
            'message' => 'Application and configuration caches cleared successfully.',
        ]);
    }

    public function diagnostics(): JsonResponse
    {
        $start = microtime(true);
        DB::select('SELECT 1');
        $dbMs = round((microtime(true) - $start) * 1000, 2);

        $openErrors = Schema::hasTable('frontend_error_logs')
            ? DB::table('frontend_error_logs')->where('resolved', false)->count()
            : 0;
        $failedOutbox = Schema::hasTable('outbox_events')
            ? DB::table('outbox_events')->whereIn('status', ['failed', 'dead_letter'])->count()
            : 0;
        $activeTokens = Schema::hasTable('personal_access_tokens')
            ? DB::table('personal_access_tokens')->count()
            : 0;

        $checks = [
            ['name' => 'Database Connectivity & Latency', 'status' => $dbMs < 150 ? 'pass' : 'warn', 'detail' => "{$dbMs} ms response"],
            ['name' => 'Storage Directory Writable', 'status' => is_writable(storage_path()) ? 'pass' : 'fail', 'detail' => storage_path()],
            ['name' => 'Frontend Crash Backlog', 'status' => $openErrors === 0 ? 'pass' : 'warn', 'detail' => "{$openErrors} open crash(es)"],
            ['name' => 'Transactional Outbox Health', 'status' => $failedOutbox === 0 ? 'pass' : 'warn', 'detail' => "{$failedOutbox} failed/dead-letter event(s)"],
            ['name' => 'Active Sanctum API Sessions', 'status' => 'pass', 'detail' => "{$activeTokens} active token(s)"],
        ];

        $score = max(0, 100 - ($openErrors * 5) - ($failedOutbox * 10));

        $outbox = Schema::hasTable('outbox_events')
            ? DB::table('outbox_events')->orderByDesc('id')->limit(30)->get()
            : collect();

        $snippets = Schema::hasTable('dev_sql_snippets')
            ? DB::table('dev_sql_snippets')->orderByDesc('id')->get()
            : collect();

        return response()->json([
            'health_score' => $score,
            'db_latency_ms' => $dbMs,
            'checks' => $checks,
            'outbox_events' => $outbox,
            'sql_snippets' => $snippets,
        ]);
    }

    public function retryOutbox(): JsonResponse
    {
        $updated = Schema::hasTable('outbox_events')
            ? DB::table('outbox_events')->whereIn('status', ['failed', 'dead_letter'])->update(['status' => 'pending', 'attempts' => 0, 'last_error' => null])
            : 0;

        return response()->json(['requeued' => $updated]);
    }

    public function storeSqlSnippet(Request $request): JsonResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category' => ['nullable', 'string', 'max:48'],
            'sql_query' => ['required', 'string', 'max:2000'],
        ]);
        if (! preg_match('/^\s*SELECT\b/i', $v['sql_query'])) {
            return response()->json(['message' => 'Only read-only SELECT queries can be saved as snippets.'], 422);
        }
        $id = DB::table('dev_sql_snippets')->insertGetId([
            'name' => trim($v['name']),
            'category' => $v['category'] ?? 'diagnostics',
            'sql_query' => trim($v['sql_query']),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('dev_sql_snippets')->find($id)], 201);
    }

    public function deleteSqlSnippet(int $id): JsonResponse
    {
        DB::table('dev_sql_snippets')->where('id', $id)->delete();

        return response()->json(['deleted' => true]);
    }

    private function seedDefaultSettingsIfEmpty(): void
    {
        if (DB::table('system_settings')->count() > 0) {
            return;
        }
        $now = now('UTC');
        DB::table('system_settings')->insert([
            ['setting_key' => 'db.connection_pool_size', 'category' => 'database', 'setting_value' => '25', 'is_secret' => false, 'description' => 'Max concurrent database connections per worker pool', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['setting_key' => 'db.slow_query_threshold_ms', 'category' => 'database', 'setting_value' => '250', 'is_secret' => false, 'description' => 'Log database queries slower than threshold (ms)', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['setting_key' => 'api.rate_limit_per_min', 'category' => 'api', 'setting_value' => '180', 'is_secret' => false, 'description' => 'API requests allowed per minute per tenant token', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['setting_key' => 'outbox.dispatch_batch_size', 'category' => 'architecture', 'setting_value' => '50', 'is_secret' => false, 'description' => 'Max events dispatched per transactional outbox cycle', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['setting_key' => 'telemetry.capture_frontend_errors', 'category' => 'frontend', 'setting_value' => 'true', 'is_secret' => false, 'description' => 'Automatically capture React/JS runtime errors to Developer Portal', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['setting_key' => 'architecture.strict_lazy_loading', 'category' => 'architecture', 'setting_value' => 'true', 'is_secret' => false, 'description' => 'Enforce Eloquent Model::preventLazyLoading across all 25 packages', 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
