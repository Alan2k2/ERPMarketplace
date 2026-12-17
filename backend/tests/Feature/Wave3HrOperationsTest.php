<?php

declare(strict_types=1);

namespace Tests\Feature;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;
use Nubicus\PlatformCore\Domain\Events\DomainEvent;
use Nubicus\PlatformCore\Infrastructure\Events\OutboxDispatcher;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\OutboxEventModel;
use Tests\TestCase;

final class Wave3HrOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function registerTenant(string $email, string $name, array $apps = ['platform-core', 'accounting', 'crm', 'hrms', 'inventory']): array
    {
        return $this->postJson('/api/v1/auth/register', [
            'name' => 'Owner '.$name,
            'email' => $email,
            'password' => 'StrongPass123!',
            'tenant_name' => $name,
            'company_name' => $name.' HQ',
            'currency' => 'USD',
            'entitled_apps' => $apps,
        ])->assertCreated()->json();
    }

    private function headersFor(array $auth): array
    {
        return [
            'Authorization' => 'Bearer '.$auth['token'],
            'X-Tenant-Id' => (string) $auth['tenant']['id'],
            'X-Company-Id' => (string) $auth['company']['id'],
        ];
    }

    public function test_hrms_runs_standalone_and_payroll_approval_integrates_with_accounting_idempotently(): void
    {
        $tenant = $this->registerTenant('hr@wave3.test', 'Wave3 HR Corp');
        $headers = $this->headersFor($tenant);

        // Install HRMS and Accounting
        $this->withHeaders($headers)->postJson('/api/v1/apps/hrms/install')->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();

        // Create two employees
        $emp1 = $this->withHeaders($headers)->postJson('/api/v1/hrms/employees', [
            'employee_code' => 'EMP-001',
            'full_name' => 'Priya Nair',
            'department' => 'Engineering',
            'base_monthly_salary' => 6000,
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson('/api/v1/hrms/employees', [
            'employee_code' => 'EMP-002',
            'full_name' => 'David Kim',
            'department' => 'Finance',
            'base_monthly_salary' => 4000,
        ])->assertCreated();

        // Record attendance & leave approval
        $this->withHeaders($headers)->postJson('/api/v1/hrms/attendance', [
            'employee_id' => $emp1['id'],
            'work_date' => '2026-12-16',
            'status' => 'present',
            'hours_worked' => 8,
        ])->assertCreated();

        $leave = $this->withHeaders($headers)->postJson('/api/v1/hrms/leaves', [
            'employee_id' => $emp1['id'],
            'leave_type' => 'annual',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'days' => 2,
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson("/api/v1/hrms/leaves/{$leave['id']}/decide", [
            'status' => 'approved',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        // Draft payroll run: 6000 + 4000 = 10000 gross, 10% deduction = 1000, net = 9000
        $run = $this->withHeaders($headers)->postJson('/api/v1/hrms/payroll/runs', [
            'period_label' => '2026-12',
        ])->assertCreated()->json('data');

        $this->assertSame('10000.0000', $run['total_gross']);
        $this->assertSame('9000.0000', $run['total_net']);

        // Maker-checker check: strict_maker_checker=true rejects same-user approval
        $this->withHeaders($headers)->postJson("/api/v1/hrms/payroll/runs/{$run['id']}/approve", [
            'strict_maker_checker' => true,
        ])->assertForbidden();

        // Owner approves payroll run -> records payroll.run.approved.v1 in Outbox
        $this->withHeaders($headers)->postJson("/api/v1/hrms/payroll/runs/{$run['id']}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $outboxRow = OutboxEventModel::query()
            ->where('tenant_id', $tenant['tenant']['id'])
            ->where('type', 'payroll.run.approved.v1')
            ->firstOrFail();

        // Dispatch Outbox -> Accounting auto-posts balanced 10000.0000 journal
        $this->withHeaders($headers)->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);

        $this->assertSame(1, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());

        $this->withHeaders($headers)->getJson('/api/v1/accounting/reports/trial-balance')
            ->assertOk()
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonPath('data.total_debit', '10000.0000')
            ->assertJsonPath('data.total_credit', '10000.0000');

        // Duplicate delivery of payroll.run.approved.v1 is deduplicated by inbox_receipts
        /** @var OutboxDispatcher $dispatcher */
        $dispatcher = app(OutboxDispatcher::class);
        $dup = $dispatcher->deliverToConsumers(new DomainEvent(
            eventId: $outboxRow->event_id,
            tenantId: (int) $outboxRow->tenant_id,
            companyId: (int) $outboxRow->company_id,
            type: $outboxRow->type,
            schemaVersion: $outboxRow->schema_version,
            payload: $outboxRow->payload_json,
            occurredAt: new DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ));

        $this->assertSame(0, $dup['processed']);
        $this->assertSame(1, $dup['skipped']);
        $this->assertSame(1, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());
    }

    public function test_inventory_ledger_enforces_non_negative_stock_and_procurement_grn_posts_to_accounting(): void
    {
        $tenant = $this->registerTenant('inv@wave3.test', 'Wave3 Supply Co');
        $headers = $this->headersFor($tenant);

        // Install Inventory & Accounting
        $this->withHeaders($headers)->postJson('/api/v1/apps/inventory/install')->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();

        $bins = $this->withHeaders($headers)->getJson('/api/v1/inventory/bins')->assertOk()->json('data');
        $this->assertCount(1, $bins);
        $binId = $bins[0]['id'];

        $item = $this->withHeaders($headers)->postJson('/api/v1/inventory/items', [
            'sku' => 'WIDGET-X',
            'name' => 'Precision Widget X',
            'unit_cost' => 50,
        ])->assertCreated()->json('data');

        // Attempting to issue stock when on_hand = 0 must be rejected
        $this->withHeaders($headers)->postJson('/api/v1/inventory/stock-moves', [
            'item_id' => $item['id'],
            'bin_id' => $binId,
            'move_type' => 'issue',
            'quantity' => 5,
        ])->assertUnprocessable();

        // Create Purchase Order for 20 units @ $50 = $1000
        $po = $this->withHeaders($headers)->postJson('/api/v1/inventory/purchase-orders', [
            'supplier_name' => 'Apex Parts Co',
            'item_id' => $item['id'],
            'bin_id' => $binId,
            'quantity' => 20,
            'unit_cost' => 50,
        ])->assertCreated()->json('data');

        $this->assertSame('1000.0000', $po['total_cost']);

        // Receive PO -> records stock move (+20) and emits inventory.goods.received.v1
        $this->withHeaders($headers)->postJson("/api/v1/inventory/purchase-orders/{$po['id']}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', 'received');

        // Now issuing 8 units succeeds, leaving 12 on hand
        $this->withHeaders($headers)->postJson('/api/v1/inventory/stock-moves', [
            'item_id' => $item['id'],
            'bin_id' => $binId,
            'move_type' => 'issue',
            'quantity' => 8,
        ])->assertCreated();

        $itemsAfter = $this->withHeaders($headers)->getJson('/api/v1/inventory/items')->assertOk()->json('data');
        $this->assertEquals(12, (float) $itemsAfter[0]['on_hand_qty']);

        // Dispatch Outbox -> Accounting auto-posts Debit Inventory Asset (1200) / Credit AP (2000) for $1000
        $this->withHeaders($headers)->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);

        $this->withHeaders($headers)->getJson('/api/v1/accounting/reports/trial-balance')
            ->assertOk()
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonPath('data.total_debit', '1000.0000')
            ->assertJsonPath('data.total_credit', '1000.0000');
    }
}
