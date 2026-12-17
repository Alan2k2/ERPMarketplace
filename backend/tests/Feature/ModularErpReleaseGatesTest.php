<?php

declare(strict_types=1);

namespace Tests\Feature;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\Queries\JournalList;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;
use Nubicus\Accounting\Presentation\Http\Resources\JournalResource;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Domain\ValueObjects\ReadScope;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\AuditEvent;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\OutboxEventModel;
use Nubicus\PlatformCore\Infrastructure\Registry\ManifestValidator;
use Tests\TestCase;

final class ModularErpReleaseGatesTest extends TestCase
{
    use RefreshDatabase;

    private function registerTenant(string $email, string $tenantName, array $entitledApps = ['platform-core', 'accounting', 'crm']): array
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Owner '.$tenantName,
            'email' => $email,
            'password' => 'StrongPass123!',
            'tenant_name' => $tenantName,
            'company_name' => $tenantName.' Corp',
            'currency' => 'USD',
            'entitled_apps' => $entitledApps,
        ]);

        $res->assertCreated();

        return $res->json();
    }

    private function headersFor(array $auth, ?string $idempotencyKey = null): array
    {
        $headers = [
            'Authorization' => 'Bearer '.$auth['token'],
            'X-Tenant-Id' => (string) $auth['tenant']['id'],
            'X-Company-Id' => (string) $auth['company']['id'],
        ];

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $headers;
    }

    /**
     * SRA.pdf Page 12 helper: count SQL queries executed within a closure (including serialization).
     */
    private function measureQueries(callable $fn): int
    {
        $count = 0;
        DB::listen(function () use (&$count): void {
            $count++;
        });

        $fn();

        return $count;
    }

    public function test_two_tenants_are_strictly_isolated_and_cross_tenant_attempts_are_audited(): void
    {
        $tenantA = $this->registerTenant('alice@alpha.test', 'Alpha Inc');
        $tenantB = $this->registerTenant('bob@beta.test', 'Beta LLC');

        // Tenant B tries to access Tenant A's workspace by forging X-Tenant-Id header
        $this->withHeaders([
            'Authorization' => 'Bearer '.$tenantB['token'],
            'X-Tenant-Id' => (string) $tenantA['tenant']['id'],
        ])->getJson('/api/v1/workspace/apps')
            ->assertForbidden()
            ->assertJsonPath('error', 'forbidden_tenant');

        // Verify denial was recorded in immutable audit_events
        $this->assertTrue(
            AuditEvent::query()
                ->where('tenant_id', $tenantA['tenant']['id'])
                ->where('action', 'tenant.access')
                ->where('outcome', 'denied')
                ->exists()
        );
    }

    public function test_crm_runs_standalone_without_accounting_and_uninstalled_apps_are_blocked(): void
    {
        // Tenant only entitled to CRM (not Accounting)
        $tenant = $this->registerTenant('crmonly@demo.test', 'CRM Only Co', ['platform-core', 'crm']);
        $headers = $this->headersFor($tenant);

        // Install CRM
        $this->withHeaders($headers)
            ->postJson('/api/v1/apps/crm/install')
            ->assertOk()
            ->assertJsonPath('status', 'active');

        // Accounting endpoint must be denied (not entitled)
        $this->withHeaders($headers)
            ->getJson('/api/v1/accounting/accounts')
            ->assertForbidden()
            ->assertJsonPath('error', 'app_not_entitled');

        // CRM works completely standalone
        $contact = $this->withHeaders($headers)
            ->postJson('/api/v1/crm/contacts', ['name' => 'Jane Buyer', 'email' => 'jane@buyer.test'])
            ->assertCreated()
            ->json('data');

        $deal = $this->withHeaders($headers)
            ->postJson('/api/v1/crm/deals', [
                'title' => 'Standalone CRM Deal',
                'contact_id' => $contact['id'],
                'amount' => 1500,
            ])
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->postJson("/api/v1/crm/deals/{$deal['id']}/win")
            ->assertOk()
            ->assertJsonPath('data.stage', 'won');

        // Dispatching outbox succeeds cleanly even without Accounting installed
        $this->withHeaders($headers)
            ->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);
    }

    public function test_marketplace_install_is_idempotent_and_disable_immediately_blocks_access(): void
    {
        $tenant = $this->registerTenant('ops@acme.test', 'Acme Ops');
        $headers = $this->headersFor($tenant);

        // Install accounting twice -> no duplicate default accounts
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();
        $firstCount = AccountModel::query()->where('tenant_id', $tenant['tenant']['id'])->count();
        $this->assertSame(9, $firstCount);

        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();
        $secondCount = AccountModel::query()->where('tenant_id', $tenant['tenant']['id'])->count();
        $this->assertSame(9, $secondCount);

        // Disable accounting -> immediate 403 on accounting routes
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/disable')
            ->assertOk()
            ->assertJsonPath('status', 'disabled');

        $this->withHeaders($headers)->getJson('/api/v1/accounting/accounts')
            ->assertForbidden()
            ->assertJsonPath('error', 'app_not_active');

        // Re-activate -> access restored with preserved data
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/activate')
            ->assertOk()
            ->assertJsonPath('status', 'active');

        $this->withHeaders($headers)->getJson('/api/v1/accounting/accounts')
            ->assertOk()
            ->assertJsonCount(9, 'data');
    }

    public function test_accounting_enforces_balanced_immutable_journals_and_idempotency(): void
    {
        $tenant = $this->registerTenant('fin@ledger.test', 'Ledger Co');
        $headers = $this->headersFor($tenant);

        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();

        $accounts = $this->withHeaders($headers)->getJson('/api/v1/accounting/accounts')->json('data');
        $cashId = collect($accounts)->firstWhere('code', '1000')['id'];
        $revenueId = collect($accounts)->firstWhere('code', '4000')['id'];

        // 1. Unbalanced journal must be rejected
        $this->withHeaders($headers)->postJson('/api/v1/accounting/journals', [
            'entry_date' => '2026-12-16',
            'description' => 'Unbalanced attempt',
            'lines' => [
                ['account_id' => $cashId, 'debit' => 500, 'credit' => 0],
                ['account_id' => $revenueId, 'debit' => 0, 'credit' => 400],
            ],
        ])->assertUnprocessable();

        // 2. Balanced journal with Idempotency-Key posts once
        $payload = [
            'entry_date' => '2026-12-16',
            'description' => 'Initial sales receipt',
            'lines' => [
                ['account_id' => $cashId, 'debit' => 1250.50, 'credit' => 0],
                ['account_id' => $revenueId, 'debit' => 0, 'credit' => 1250.50],
            ],
        ];

        $first = $this->withHeaders($this->headersFor($tenant, 'idem-jrn-1'))
            ->postJson('/api/v1/accounting/journals', $payload)
            ->assertCreated();
        $journalId = $first->json('data.id');

        // Replaying exact same key + payload returns replayed response without creating a second journal
        $this->withHeaders($this->headersFor($tenant, 'idem-jrn-1'))
            ->postJson('/api/v1/accounting/journals', $payload)
            ->assertCreated()
            ->assertHeader('X-Idempotency-Replayed', 'true')
            ->assertJsonPath('data.id', $journalId);

        $this->assertSame(1, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());

        // Reusing same key with different payload -> 409 Conflict
        $payload['description'] = 'Tampered payload';
        $this->withHeaders($this->headersFor($tenant, 'idem-jrn-1'))
            ->postJson('/api/v1/accounting/journals', $payload)
            ->assertConflict();

        // 3. Posted journal is immutable (PUT/DELETE rejected with 409)
        $this->withHeaders($headers)
            ->deleteJson("/api/v1/accounting/journals/{$journalId}")
            ->assertConflict()
            ->assertJsonPath('error', 'immutable_ledger');

        // 4. Trial Balance reconciles and is balanced
        $this->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/trial-balance')
            ->assertOk()
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonPath('data.total_debit', '1250.5000')
            ->assertJsonPath('data.total_credit', '1250.5000');
    }

    public function test_outbox_and_inbox_deduplicate_cross_product_crm_to_accounting_events(): void
    {
        $tenant = $this->registerTenant('suite@nubicus.test', 'Suite Corp');
        $headers = $this->headersFor($tenant);

        // Install both CRM and Accounting
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/apps/crm/install')->assertOk();

        $deal = $this->withHeaders($headers)->postJson('/api/v1/crm/deals', [
            'title' => 'Enterprise Suite Deal',
            'amount' => 9500,
        ])->assertCreated()->json('data');

        // Mark deal won -> writes crm.deal.won.v1 to outbox_events
        $this->withHeaders($headers)->postJson("/api/v1/crm/deals/{$deal['id']}/win")->assertOk();

        $outboxRow = OutboxEventModel::query()
            ->where('tenant_id', $tenant['tenant']['id'])
            ->where('type', 'crm.deal.won.v1')
            ->firstOrFail();

        // First dispatch posts exactly 1 journal in Accounting
        $this->withHeaders($headers)->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);

        $this->assertSame(1, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());

        // Simulate duplicate at-least-once delivery of the exact same event_id
        /** @var OutboxDispatcher $dispatcher */
        $dispatcher = app(OutboxDispatcher::class);
        $duplicateResult = $dispatcher->deliverToConsumers(new DomainEvent(
            eventId: $outboxRow->event_id,
            tenantId: (int) $outboxRow->tenant_id,
            companyId: (int) $outboxRow->company_id,
            type: $outboxRow->type,
            schemaVersion: $outboxRow->schema_version,
            payload: $outboxRow->payload_json,
            occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ));

        $this->assertSame(0, $duplicateResult['processed']);
        $this->assertSame(1, $duplicateResult['skipped']);
        $this->assertSame(1, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());
    }

    public function test_journal_list_meets_constant_query_budget_for_10_vs_50_rows(): void
    {
        $tenant = $this->registerTenant('perf@nubicus.test', 'Perf Corp');
        $headers = $this->headersFor($tenant);

        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();

        $tenantId = (int) $tenant['tenant']['id'];
        $companyId = (int) $tenant['company']['id'];
        $userId = (int) $tenant['user']['id'];

        $cashId = (int) AccountModel::query()->where('tenant_id', $tenantId)->where('code', '1000')->value('id');
        $revId = (int) AccountModel::query()->where('tenant_id', $tenantId)->where('code', '4000')->value('id');

        /** @var PostJournal $poster */
        $poster = app(PostJournal::class);

        // Seed 50 journals before measuring
        for ($i = 1; $i <= 50; $i++) {
            $poster->execute(new PostJournalCommand(
                tenantId: $tenantId,
                companyId: $companyId,
                entryDate: '2026-12-16',
                description: "Seeded journal #{$i}",
                currency: 'USD',
                lines: [
                    new JournalLineInput($cashId, '100.0000', '0.0000'),
                    new JournalLineInput($revId, '0.0000', '100.0000'),
                ],
                postedByUserId: $userId,
            ));
        }

        /** @var JournalList $query */
        $query = app(JournalList::class);
        $scope = new ReadScope($tenantId, $companyId, $userId);

        $smallCount = $this->measureQueries(function () use ($query, $scope): void {
            $page = $query->page($scope, 10);
            JournalResource::collection($page)->resolve();
        });

        $largeCount = $this->measureQueries(function () use ($query, $scope): void {
            $page = $query->page($scope, 50);
            JournalResource::collection($page)->resolve();
        });

        // SRA.pdf Page 12: Constant query count regardless of page size (10 vs 50 rows), bounded <= 3 SQL statements
        $this->assertSame($smallCount, $largeCount);
        $this->assertLessThanOrEqual(3, $largeCount);
    }

    public function test_manifest_validator_rejects_cyclic_dependency_graphs(): void
    {
        $validator = new ManifestValidator();

        $this->expectException(InvalidArgumentException::class);
        $validator->assertAcyclic([
            'app-a' => ['id' => 'app-a', 'requires' => ['app-b' => '^1.0']],
            'app-b' => ['id' => 'app-b', 'requires' => ['app-a' => '^1.0']],
        ]);
    }
}
