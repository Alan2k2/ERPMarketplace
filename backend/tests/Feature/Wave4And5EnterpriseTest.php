<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Nubicus\Accounting\Infrastructure\Persistence\Models\JournalModel;
use Tests\TestCase;

final class Wave4And5EnterpriseTest extends TestCase
{
    use RefreshDatabase;

    private function registerTenant(string $email, string $name): array
    {
        return $this->postJson('/api/v1/auth/register', [
            'name' => 'Owner '.$name,
            'email' => $email,
            'password' => 'StrongPass123!',
            'tenant_name' => $name,
            'company_name' => $name.' HQ',
            'currency' => 'USD',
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

    public function test_wave4_manufacturing_projects_assets_and_bi_end_to_end(): void
    {
        $tenant = $this->registerTenant('ent@wave4.test', 'Enterprise Corp');
        $headers = $this->headersFor($tenant);

        // Install Accounting + Wave 4 apps
        foreach (['accounting', 'manufacturing', 'projects', 'assets'] as $slug) {
            $this->withHeaders($headers)->postJson("/api/v1/apps/{$slug}/install")->assertOk();
        }

        // 1. Manufacturing BOM -> Work Order -> Complete + QMS
        $bom = $this->withHeaders($headers)->postJson('/api/v1/manufacturing/boms', [
            'bom_code' => 'BOM-100',
            'product_name' => 'Hydraulic Pump',
            'standard_cost' => 250,
        ])->assertCreated()->json('data');

        $wo = $this->withHeaders($headers)->postJson('/api/v1/manufacturing/work-orders', [
            'bom_id' => $bom['id'],
            'planned_qty' => 10,
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson("/api/v1/manufacturing/work-orders/{$wo['id']}/complete", [
            'produced_qty' => 10,
            'scrap_qty' => 0,
            'qc_result' => 'passed',
        ])->assertOk()->assertJsonPath('data.status', 'completed');

        // 2. Projects -> Billable Timesheet (10h * $120 = $1200) -> Approve -> Outbox
        $project = $this->withHeaders($headers)->postJson('/api/v1/projects/list', [
            'code' => 'PRJ-01',
            'name' => 'Global Rollout',
            'budget' => 50000,
        ])->assertCreated()->json('data');

        $ts = $this->withHeaders($headers)->postJson('/api/v1/projects/timesheets', [
            'project_id' => $project['id'],
            'work_date' => '2026-12-16',
            'hours' => 10,
            'hourly_rate' => 120,
            'description' => 'Phase 1 implementation',
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson("/api/v1/projects/timesheets/{$ts['id']}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // 3. Assets -> Register ($12,000 @ 10%/yr = $100/mo) -> Post Depreciation -> Outbox
        $asset = $this->withHeaders($headers)->postJson('/api/v1/assets/register', [
            'asset_tag' => 'AST-001',
            'name' => 'CNC Lathe',
            'acquisition_cost' => 12000,
            'annual_depreciation_rate' => 10,
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson("/api/v1/assets/register/{$asset['id']}/depreciate")
            ->assertOk()
            ->assertJsonPath('data.depreciation_charge', '100.0000');

        // Dispatch Outbox -> Accounting auto-posts both Timesheet ($1200) and Depreciation ($100) = $1300 balanced
        $this->withHeaders($headers)->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);

        $this->assertSame(2, JournalModel::query()->where('tenant_id', $tenant['tenant']['id'])->count());

        $this->withHeaders($headers)->getJson('/api/v1/accounting/reports/trial-balance')
            ->assertOk()
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonPath('data.total_debit', '1300.0000');

        // 4. Executive BI Summary
        $this->withHeaders($headers)->getJson('/api/v1/assets/bi-summary')
            ->assertOk()
            ->assertJsonPath('data.assets_count', 1)
            ->assertJsonPath('data.assets_net_book_value', '11900.00');
    }

    public function test_wave5_vertical_bundle_activation_country_pack_and_pos_checkout(): void
    {
        $tenant = $this->registerTenant('retail@wave5.test', 'Retail Mart');
        $headers = $this->headersFor($tenant);

        // Install Verticals app
        $this->withHeaders($headers)->postJson('/api/v1/apps/verticals/install')->assertOk();

        // Activate Retail/Supermarket bundle -> auto-installs accounting, inventory, crm, verticals
        $this->withHeaders($headers)->postJson('/api/v1/verticals/bundles/retail-supermarket/activate')
            ->assertOk()
            ->assertJsonPath('status', 'active');

        // Activate India GST (18%) Country Pack separately
        $this->withHeaders($headers)->postJson('/api/v1/verticals/country-pack', [
            'country_code' => 'IN',
        ])->assertOk()->assertJsonPath('data.tax_regime', 'GST');

        // Ring up POS sale of 1000 -> +18% GST = 1180 total -> emits pos.sale.completed.v1
        $this->withHeaders($headers)->postJson('/api/v1/verticals/pos/sales', [
            'customer_name' => 'Walk-in Buyer',
            'payment_method' => 'upi',
            'subtotal' => 1000,
        ])->assertCreated()
            ->assertJsonPath('data.tax_amount', '180.0000')
            ->assertJsonPath('data.total_amount', '1180.0000');

        // Dispatch Outbox -> Accounting auto-posts Cash/Sales Revenue for 1180.0000
        $this->withHeaders($headers)->postJson('/api/v1/outbox/dispatch')
            ->assertOk()
            ->assertJsonPath('stats.failed', 0);

        $this->withHeaders($headers)->getJson('/api/v1/accounting/reports/trial-balance')
            ->assertOk()
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonPath('data.total_debit', '1180.0000');
    }

    public function test_executive_dashboard_150_modules_and_ar_ap_financial_statements(): void
    {
        $tenant = $this->registerTenant('cfo@enterprise.test', 'Global Holdings');
        $headers = $this->headersFor($tenant);

        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();

        // 600-module enterprise catalogue endpoint returns all 600 sub-modules
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules-150')
            ->assertOk()
            ->assertJsonPath('total', 600);

        // Issue AR Customer Invoice ($2000) and mark paid
        $inv = $this->withHeaders($headers)->postJson('/api/v1/accounting/invoices', [
            'invoice_type' => 'receivable',
            'party_name' => 'Enterprise Client Inc',
            'issue_date' => '2026-12-16',
            'due_date' => '2026-12-30',
            'subtotal' => 2000,
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->postJson("/api/v1/accounting/invoices/{$inv['id']}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        // P&L & Balance Sheet reflect $2000 revenue & net income
        $this->withHeaders($headers)->getJson('/api/v1/accounting/reports/financial-statements')
            ->assertOk()
            ->assertJsonPath('data.profit_and_loss.total_revenue', '2000.0000')
            ->assertJsonPath('data.profit_and_loss.net_income', '2000.0000');

        // Executive Dashboard returns live aggregated finance KPIs
        $this->withHeaders($headers)->getJson('/api/v1/workspace/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.finance.total_revenue', 2000);
    }

    public function test_super_admin_controls_are_protected_and_can_suspend_tenants(): void
    {
        $owner = $this->registerTenant('owner@boltoni.test', 'Boltoni HQ');
        $customer = $this->registerTenant('cust@client.test', 'Client Workspace');

        // Standard user is denied Super Admin access
        $this->withHeaders($this->headersFor($owner))
            ->getJson('/api/v1/super-admin/overview')
            ->assertForbidden()
            ->assertJsonPath('error', 'forbidden_super_admin');

        // Promote owner to Super Admin
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $owner['user']['id'])
            ->update(['is_super_admin' => true]);
        $this->app['auth']->forgetGuards();

        // Super Admin can view all tenants globally
        $this->withHeaders($this->headersFor($owner))
            ->getJson('/api/v1/super-admin/overview')
            ->assertOk()
            ->assertJsonPath('metrics.total_tenants', 2);

        // Super Admin suspends customer tenant -> customer is immediately blocked (403 tenant_suspended)
        $this->withHeaders($this->headersFor($owner))
            ->postJson("/api/v1/super-admin/tenants/{$customer['tenant']['id']}/status", ['status' => 'suspended'])
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeaders($this->headersFor($customer))
            ->getJson('/api/v1/workspace/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error', 'tenant_suspended');

        // Suspended customer cannot log in -> receives 403 account_suspended
        $this->postJson('/api/v1/auth/login', [
            'email' => 'cust@client.test',
            'password' => 'StrongPass123!',
        ])->assertForbidden()
            ->assertJsonPath('error', 'account_suspended');

        // Suspended customer sends message to Super Admin
        $appealId = $this->postJson('/api/v1/support/suspension-appeal', [
            'email' => 'cust@client.test',
            'tenant_id' => $customer['tenant']['id'],
            'tenant_name' => 'Client Workspace',
            'message' => 'Please reactivate our workspace, billing is resolved.',
        ])->assertCreated()->json('message_id');

        // Super Admin sees message on dashboard and resolves + reactivates tenant
        $this->app['auth']->forgetGuards();
        $this->withHeaders($this->headersFor($owner))
            ->getJson('/api/v1/super-admin/overview')
            ->assertOk()
            ->assertJsonPath('metrics.open_support_messages', 1);

        $this->withHeaders($this->headersFor($owner))
            ->postJson("/api/v1/super-admin/support-messages/{$appealId}/resolve", ['reactivate_tenant' => true])
            ->assertOk()
            ->assertJsonPath('reactivated_tenant', true);

        // Customer can now log in again
        $this->postJson('/api/v1/auth/login', [
            'email' => 'cust@client.test',
            'password' => 'StrongPass123!',
        ])->assertOk();
    }

    public function test_complete_erp_expansion_packages_work_end_to_end(): void
    {
        $ws = $this->registerTenant('ops@expansion.test', 'Expansion Corp');
        $headers = $this->headersFor($ws);

        foreach (['procurement', 'fieldservice', 'qms', 'knowledge', 'iot'] as $slug) {
            $this->withHeaders($headers)
                ->postJson("/api/v1/apps/{$slug}/install")
                ->assertOk();
        }

        // 1. Procurement (Suppliers, PRs, RFQs & Vendor toggle)
        $supId = $this->withHeaders($headers)
            ->postJson('/api/v1/procurement/suppliers', ['name' => 'Apex Steel Ltd', 'category' => 'Raw Materials', 'rating' => 5])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/procurement/suppliers/{$supId}/status")
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');
        $prId = $this->withHeaders($headers)
            ->postJson('/api/v1/procurement/requisitions', ['department' => 'Production', 'item_description' => 'CNC Blades', 'estimated_cost' => 1500])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/procurement/requisitions/{$prId}/decide", ['status' => 'approved'])
            ->assertOk();
        $rfqId = $this->withHeaders($headers)
            ->postJson('/api/v1/procurement/rfqs', ['title' => 'Q4 Steel Supply', 'supplier_id' => $supId, 'quoted_amount' => 18000])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/procurement/rfqs/{$rfqId}/award")
            ->assertOk()
            ->assertJsonPath('data.status', 'awarded');

        // 2. Field Service (Dispatches, Spare Parts & AMC Renew)
        $fsId = $this->withHeaders($headers)
            ->postJson('/api/v1/fieldservice/dispatches', ['customer_site' => 'Plant B', 'technician' => 'R. Patel', 'service_task' => 'HVAC Calibration'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson('/api/v1/fieldservice/parts', ['dispatch_id' => $fsId, 'part_sku' => 'FLT-90', 'qty' => 2, 'unit_cost' => 45])
            ->assertCreated();
        $this->withHeaders($headers)
            ->postJson("/api/v1/fieldservice/dispatches/{$fsId}/status", ['status' => 'completed'])
            ->assertOk();
        $amcId = $this->withHeaders($headers)
            ->postJson('/api/v1/fieldservice/amcs', ['customer_name' => 'Metro Mall', 'annual_fee' => 9600])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/fieldservice/amcs/{$amcId}/status", ['status' => 'renewed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'renewed');

        // 3. QMS (NCRs & ISO Internal Audits)
        $ncrId = $this->withHeaders($headers)
            ->postJson('/api/v1/qms/ncrs', ['title' => 'Torque out of spec', 'severity' => 'major', 'capa_action' => 'Recalibrate wrench'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/qms/ncrs/{$ncrId}/status", ['status' => 'closed'])
            ->assertOk();
        $auditId = $this->withHeaders($headers)
            ->postJson('/api/v1/qms/audits', ['standard' => 'ISO 9001:2015', 'scope' => 'Line A', 'auditor' => 'Dr. Cho'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/qms/audits/{$auditId}/complete", ['score' => 94])
            ->assertOk()
            ->assertJsonPath('data.status', 'passed');

        // 4. Knowledge Base & Intranet (Articles, Read Acknowledgements & Pinned Posts)
        $artId = $this->withHeaders($headers)
            ->postJson('/api/v1/knowledge/articles', ['title' => 'ISO Lockout SOP', 'category' => 'SOP', 'body' => 'Step 1: Isolate main breaker.'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/knowledge/articles/{$artId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'PUBLISHED');
        $this->withHeaders($headers)
            ->postJson("/api/v1/knowledge/articles/{$artId}/acknowledge")
            ->assertCreated()
            ->assertJsonPath('ack_count', 1);
        $postId = $this->withHeaders($headers)
            ->postJson('/api/v1/knowledge/posts', ['title' => 'Q4 Townhall', 'message' => 'Friday 10 AM UTC'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson("/api/v1/knowledge/posts/{$postId}/pin")
            ->assertOk();

        // 5. IoT & Device Telemetry (Auto-Alert Rules + Alert Resolution)
        $devId = $this->withHeaders($headers)
            ->postJson('/api/v1/iot/devices', ['device_code' => 'SNS-100', 'name' => 'Cold Room Sensor', 'sensor_type' => 'TEMPERATURE'])
            ->assertCreated()->json('data.id');
        $this->withHeaders($headers)
            ->postJson('/api/v1/iot/rules', ['name' => 'Max Cold Temp', 'sensor_type' => 'TEMPERATURE', 'operator' => 'GT', 'threshold_value' => 8.0])
            ->assertCreated();
        // Ingest 11.4 without is_alert -> rule auto-flags is_alert = true
        $readingId = $this->withHeaders($headers)
            ->postJson('/api/v1/iot/readings', ['device_id' => $devId, 'metric_name' => 'Temp', 'reading_value' => 11.4, 'unit' => '°C'])
            ->assertCreated()
            ->assertJsonPath('data.is_alert', 1)
            ->json('data.id');
        $this->withHeaders($headers)
            ->getJson('/api/v1/iot/devices')
            ->assertOk()
            ->assertJsonPath('kpis.active_alerts', 1)
            ->assertJsonPath('kpis.active_rules', 1);
        $this->withHeaders($headers)
            ->postJson("/api/v1/iot/readings/{$readingId}/resolve")
            ->assertOk();

        // 6. Global Cross-Package Search
        $this->withHeaders($headers)
            ->getJson('/api/v1/workspace/global-search?q=Apex')
            ->assertOk()
            ->assertJsonPath('results.0.app_slug', 'procurement');

        // 7. Proper Notifications Center (Live Alerts + Stored Notifications + Read Lifecycle)
        $notifId = $this->withHeaders($headers)
            ->postJson('/api/v1/workspace/notifications', [
                'title' => 'Month-End Close Reminder',
                'message' => 'Finalize all AR/AP journals before 18:00 UTC.',
                'severity' => 'warning',
                'category' => 'Accounting',
                'app_slug' => 'accounting',
            ])
            ->assertCreated()
            ->json('data.id');

        $beforeUnread = $this->withHeaders($headers)
            ->getJson('/api/v1/workspace/notifications')
            ->assertOk()
            ->json('counts.unread');
        $this->assertGreaterThanOrEqual(1, $beforeUnread);

        $this->withHeaders($headers)
            ->postJson("/api/v1/workspace/notifications/{$notifId}/read")
            ->assertOk()
            ->assertJsonPath('marked_read', true);

        $this->withHeaders($headers)
            ->getJson('/api/v1/workspace/notifications')
            ->assertOk()
            ->assertJsonPath('counts.unread', $beforeUnread - 1);

        $this->withHeaders($headers)
            ->postJson('/api/v1/workspace/notifications/read-all')
            ->assertOk();
    }

    public function test_developer_portal_access_apis_errors_database_and_config(): void
    {
        $ws = $this->registerTenant('dev@boltoni.test', 'Boltoni Engineering');
        $headers = $this->headersFor($ws);

        // Regular user is blocked from Developer Portal (403)
        $this->withHeaders($headers)
            ->getJson('/api/v1/dev/overview')
            ->assertForbidden()
            ->assertJsonPath('error', 'developer_required');

        // Promote user to Developer
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $ws['user']['id'])
            ->update(['is_developer' => true]);
        $this->app['auth']->forgetGuards();

        // 1. Overview & Architecture
        $this->withHeaders($headers)
            ->getJson('/api/v1/dev/overview')
            ->assertOk()
            ->assertJsonPath('metrics.packages_count', 41);

        $this->withHeaders($headers)
            ->getJson('/api/v1/dev/architecture')
            ->assertOk();

        // 2. API Route Introspection
        $routesRes = $this->withHeaders($headers)
            ->getJson('/api/v1/dev/routes')
            ->assertOk();
        $this->assertGreaterThan(50, $routesRes->json('total'));

        // 3. Frontend Error Telemetry & Resolution
        $errId = $this->postJson('/api/v1/telemetry/frontend-error', [
            'error_type' => 'react_boundary',
            'message' => 'Uncaught ReferenceError: chartData is not defined',
            'component' => 'AccountingApp',
        ])->assertCreated()->json('id');

        $this->withHeaders($headers)
            ->getJson('/api/v1/dev/frontend-errors')
            ->assertOk()
            ->assertJsonPath('open_count', 1);

        $this->withHeaders($headers)
            ->postJson("/api/v1/dev/frontend-errors/{$errId}/resolve")
            ->assertOk()
            ->assertJsonPath('resolved', true);

        // 4. Database Explorer & Read-Only SQL Guard
        $this->withHeaders($headers)
            ->getJson('/api/v1/dev/database')
            ->assertOk();

        $this->withHeaders($headers)
            ->postJson('/api/v1/dev/database/query', ['sql' => 'SELECT id, email FROM users LIMIT 5'])
            ->assertOk()
            ->assertJsonPath('count', 1);

        // Mutating SQL must be blocked (422)
        $this->withHeaders($headers)
            ->postJson('/api/v1/dev/database/query', ['sql' => 'DELETE FROM users'])
            ->assertUnprocessable();

        // 5. System & DB Config Settings
        $this->withHeaders($headers)
            ->postJson('/api/v1/dev/settings', [
                'setting_key' => 'db.connection_pool_size',
                'category' => 'database',
                'setting_value' => '50',
            ])
            ->assertOk()
            ->assertJsonPath('data.setting_value', '50');
    }

    public function test_thirty_app_suite_expansion_packages_work_end_to_end(): void
    {
        $ws = $this->registerTenant('suite30@boltoni.test', 'Suite30 Corp');
        $headers = $this->headersFor($ws);

        foreach (['billing', 'maintenance', 'plm', 'risk', 'travel', 'support'] as $slug) {
            $this->withHeaders($headers)->postJson("/api/v1/apps/{$slug}/install")->assertOk();
        }

        // Billing
        $this->withHeaders($headers)->postJson('/api/v1/billing/plans', ['name' => 'Enterprise Metered', 'billing_cycle' => 'monthly', 'base_price' => 999])->assertCreated();
        $mId = $this->withHeaders($headers)->postJson('/api/v1/billing/meters', ['customer_name' => 'Acme', 'metric_name' => 'API Calls', 'units_used' => 100, 'unit_rate' => 2])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/billing/meters/{$mId}/invoice")->assertOk();

        // Maintenance (CMMS)
        $eqId = $this->withHeaders($headers)->postJson('/api/v1/maintenance/equipment', ['name' => 'Hydraulic Press 01', 'location' => 'Bay 2', 'criticality' => 'critical'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson('/api/v1/maintenance/work-orders', ['equipment_id' => $eqId, 'title' => 'Seal Replacement', 'wo_type' => 'preventive'])->assertCreated();

        // PLM
        $pId = $this->withHeaders($headers)->postJson('/api/v1/plm/products', ['name' => 'Smart Inverter X2'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/plm/products/{$pId}/stage", ['stage' => 'prototype'])->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/plm/ecos', ['product_id' => $pId, 'title' => 'Upgrade PCB thermal pad'])->assertCreated();

        // Risk (ERM)
        $this->withHeaders($headers)->postJson('/api/v1/risk/risks', ['title' => 'Supplier concentration', 'category' => 'operational', 'likelihood' => 4, 'impact' => 4])->assertCreated()->assertJsonPath('data.score', 16);
        $this->withHeaders($headers)->postJson('/api/v1/risk/controls', ['name' => 'Dual Sourcing Policy', 'owner_name' => 'VP Supply Chain'])->assertCreated();

        // Travel
        $tId = $this->withHeaders($headers)->postJson('/api/v1/travel/trips', ['traveler_name' => 'Elena Vance', 'destination' => 'Berlin', 'purpose' => 'Trade Show', 'estimated_budget' => 2400])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/travel/trips/{$tId}/decide", ['status' => 'approved'])->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/travel/per-diems', ['trip_id' => $tId, 'category' => 'flight', 'amount' => 780])->assertCreated();

        // Customer Success & Warranty
        $this->withHeaders($headers)->postJson('/api/v1/support/accounts', ['account_name' => 'Meridian Global', 'health_score' => 55, 'csm_owner' => 'Alex Rivera'])->assertCreated()->assertJsonPath('data.renewal_status', 'at_risk');
        $wId = $this->withHeaders($headers)->postJson('/api/v1/support/warranties', ['account_name' => 'Meridian Global', 'product_sku' => 'INV-X2', 'issue_summary' => 'Fan bearing noise'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/support/warranties/{$wId}/status", ['status' => 'approved'])->assertOk();

        // Universal Package Toolkit (Tasks, Notes, Approvals & KPI Goals across all 30 packages)
        $taskId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/tasks', ['title' => 'Verify Q4 metered rates', 'priority' => 'high'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/billing/tasks/{$taskId}/toggle")->assertOk()->assertJsonPath('data.status', 'done');
        $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/notes', ['body' => 'Enterprise tier price freeze until Q2'])->assertCreated();

        $appId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/approvals', ['title' => 'Approve $15k annual discount', 'amount' => 15000])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/billing/approvals/{$appId}/decide", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');

        $goalId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/goals', ['metric_name' => 'Collection Rate', 'target_value' => 98, 'unit' => '%'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/billing/goals/{$goalId}/progress", ['current_value' => 94])->assertOk();

        // Custom Fields & Scheduled Automation Jobs across all 30 packages
        $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/custom-fields', ['field_name' => 'Cost Center', 'field_type' => 'text', 'field_value' => 'CC-400'])->assertCreated();
        $jobId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/billing/schedules', ['job_name' => 'Nightly Metering Rollup', 'frequency' => 'daily', 'action_summary' => 'Aggregate usage meters'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/billing/schedules/{$jobId}/run")->assertOk()->assertJsonPath('data.run_count', 1);
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/billing/schedules/{$jobId}/toggle")->assertOk();

        // Extra domain actions: PLM revision bump + Billing bulk invoice
        $this->withHeaders($headers)->postJson("/api/v1/plm/products/{$pId}/bump-revision")->assertOk()->assertJsonPath('data.revision', 'Rev-B');
        $this->withHeaders($headers)->postJson('/api/v1/billing/meters/invoice-all')->assertOk();

        $this->withHeaders($headers)->getJson('/api/v1/workspace/toolkit/billing')->assertOk()->assertJsonPath('open_tasks_count', 0)->assertJsonPath('pending_approvals_count', 0);
    }

    public function test_construction_and_subcontracting_erp_end_to_end(): void
    {
        $ws = $this->registerTenant('epc@buildcorp.test', 'BuildCorp EPC');
        $headers = $this->headersFor($ws);

        foreach (['construction', 'subcontract'] as $slug) {
            $this->withHeaders($headers)->postJson("/api/v1/apps/{$slug}/install")->assertOk();
        }

        // Construction Sites, BOQ, DPR & RFIs
        $siteId = $this->withHeaders($headers)->postJson('/api/v1/construction/sites', [
            'project_name' => 'Metro Bridge Package 4', 'client_name' => 'City Transit Authority', 'contract_value' => 12000000,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/construction/sites/{$siteId}/progress", ['completion_pct' => 30])->assertOk();

        $boqId = $this->withHeaders($headers)->postJson('/api/v1/construction/boq', [
            'site_id' => $siteId, 'description' => 'M45 Pre-Stressed Concrete', 'unit' => 'm3', 'estimated_qty' => 1000, 'unit_rate' => 180,
        ])->assertCreated()->json('data.id');
        $actualTotal = $this->withHeaders($headers)->postJson("/api/v1/construction/boq/{$boqId}/actual", ['add_qty' => 250])->assertOk()->json('data.actual_total');
        $this->assertEquals(45000.0, (float) $actualTotal);

        $this->withHeaders($headers)->postJson('/api/v1/construction/daily-logs', [
            'site_id' => $siteId, 'supervisor' => 'Eng. Rao', 'manpower_count' => 64, 'work_summary' => 'Pier P12 concreting completed',
        ])->assertCreated();

        $rfiId = $this->withHeaders($headers)->postJson('/api/v1/construction/rfis', [
            'site_id' => $siteId, 'subject' => 'Anchor bolt embedment depth', 'discipline' => 'structural',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/construction/rfis/{$rfiId}/answer", ['status' => 'answered'])->assertOk();

        // Subcontractors, RA Progress Billing (auto 5% retention) & Heavy Equipment
        $subId = $this->withHeaders($headers)->postJson('/api/v1/subcontract/subcontractors', [
            'company_name' => 'SteelSpan Erectors', 'trade' => 'steel', 'contract_value' => 900000, 'retention_pct' => 5,
        ])->assertCreated()->json('data.id');

        $raRes = $this->withHeaders($headers)->postJson('/api/v1/subcontract/ra-bills', [
            'subcontractor_id' => $subId, 'site_name' => 'Metro Bridge Package 4', 'work_certified_amount' => 100000,
        ])->assertCreated();
        $this->assertEquals(5000.0, (float) $raRes->json('data.retention_held'));
        $this->assertEquals(95000.0, (float) $raRes->json('data.net_payable'));

        $raId = $raRes->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/subcontract/ra-bills/{$raId}/status", ['status' => 'certified'])->assertOk();

        $eqId = $this->withHeaders($headers)->postJson('/api/v1/subcontract/equipment', [
            'site_name' => 'Metro Bridge Package 4', 'equipment_name' => 'Crawler Crane 150T', 'operator_name' => 'M. Singh', 'hours_used' => 10, 'hourly_rate' => 220,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/subcontract/equipment/{$eqId}/release")->assertOk();

        // Variation Orders (auto contract value bump), Site Materials, Snags, Retention Release & Muster Roll
        $voId = $this->withHeaders($headers)->postJson('/api/v1/construction/variation-orders', [
            'site_id' => $siteId, 'title' => 'Extra Pile Foundation Depth', 'cost_impact' => 250000, 'schedule_days_impact' => 14,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/construction/variation-orders/{$voId}/decide", ['status' => 'approved'])->assertOk();

        $mrId = $this->withHeaders($headers)->postJson('/api/v1/construction/material-requests', [
            'site_id' => $siteId, 'material_name' => 'OPC 53 Cement', 'qty' => 40, 'unit' => 'MT',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/construction/material-requests/{$mrId}/status", ['status' => 'delivered'])->assertOk();

        $snagId = $this->withHeaders($headers)->postJson('/api/v1/construction/snags', [
            'site_id' => $siteId, 'location_zone' => 'Pier P12 Deck', 'defect_description' => 'Hairline shrinkage crack', 'severity' => 'major',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/construction/snags/{$snagId}/status", ['status' => 'verified'])->assertOk();

        $this->withHeaders($headers)->postJson("/api/v1/subcontract/ra-bills/{$raId}/release-retention")->assertOk()->assertJsonPath('retention_released', true);
        $this->withHeaders($headers)->postJson('/api/v1/subcontract/muster-rolls', [
            'subcontractor_id' => $subId, 'site_name' => 'Metro Bridge Package 4', 'skilled_workers' => 20, 'unskilled_workers' => 30, 'daily_wage_total' => 5400,
        ])->assertCreated();
    }

    public function test_printing_and_packaging_erp_end_to_end(): void
    {
        $ws = $this->registerTenant('press@printpro.test', 'PrintPro Packaging');
        $headers = $this->headersFor($ws);

        $this->withHeaders($headers)->postJson('/api/v1/apps/printing/install')->assertOk();

        // 1. Print Cost Estimator (200 setup + 1000 * 0.50 = 700 base; +25% margin = 875.00)
        $estRes = $this->withHeaders($headers)->postJson('/api/v1/printing/estimates', [
            'customer_name' => 'Meridian Retail', 'job_title' => 'Product Cartons', 'print_method' => 'offset',
            'quantity' => 1000, 'setup_plate_cost' => 200, 'unit_run_cost' => 0.50, 'margin_pct' => 25,
        ])->assertCreated();
        $this->assertEquals(875.0, (float) $estRes->json('data.quoted_price'));

        // 2. Convert Estimate to Press Floor Job Ticket (auto-creates Proof)
        $jobId = $this->withHeaders($headers)->postJson('/api/v1/printing/estimates/'.$estRes->json('data.id').'/convert')
            ->assertCreated()->json('job.id');

        // 3. Approve Pre-Press Proof & Advance Press Stage with Waste Sheets
        $ov = $this->withHeaders($headers)->getJson('/api/v1/printing/overview')->assertOk();
        $proofId = $ov->json('proofs.0.id');
        $this->withHeaders($headers)->postJson("/api/v1/printing/proofs/{$proofId}/status", ['status' => 'approved_for_press'])->assertOk();
        $this->withHeaders($headers)->postJson("/api/v1/printing/jobs/{$jobId}/stage", ['stage' => 'printing', 'waste_sheets' => 45])->assertOk()->assertJsonPath('data.stage', 'printing');

        // 4. Paper / Ink Substrate Stock & Consumption
        $subId = $this->withHeaders($headers)->postJson('/api/v1/printing/substrates', [
            'name' => '300 GSM Art Card', 'category' => 'paper', 'gsm' => 300, 'stock_qty' => 5000, 'reorder_level' => 1000, 'unit' => 'sheets',
        ])->assertCreated()->json('data.id');
        $afterQty = $this->withHeaders($headers)->postJson("/api/v1/printing/substrates/{$subId}/consume", ['qty' => 1200])->assertOk()->json('data.stock_qty');
        $this->assertEquals(3800.0, (float) $afterQty);
        $restocked = $this->withHeaders($headers)->postJson("/api/v1/printing/substrates/{$subId}/restock", ['qty' => 2000])->assertOk()->json('data.stock_qty');
        $this->assertEquals(5800.0, (float) $restocked);

        // 5. Press Fleet, Die-Cut Library & Delta-E Color QC
        $prsId = $this->withHeaders($headers)->postJson('/api/v1/printing/presses', ['name' => 'Heidelberg XL 106', 'technology' => 'offset', 'max_sph' => 18000])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/printing/presses/{$prsId}/update", ['status' => 'running', 'add_impressions' => 10000])->assertOk()->assertJsonPath('data.impressions_counter', 10000);

        $dieId = $this->withHeaders($headers)->postJson('/api/v1/printing/dies', ['name' => 'Tuck-End Carton Die', 'tool_type' => 'die_cut', 'shelf_location' => 'Rack B-04'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/printing/dies/{$dieId}/mount")->assertOk()->assertJsonPath('data.usage_count', 1);

        $this->withHeaders($headers)->postJson('/api/v1/printing/color-checks', ['job_id' => $jobId, 'target_pantone' => 'Pantone 485 C', 'delta_e_value' => 1.4, 'inspector_name' => 'S. Lee'])->assertCreated()->assertJsonPath('data.result', 'pass');
        $this->withHeaders($headers)->postJson('/api/v1/printing/color-checks', ['job_id' => $jobId, 'target_pantone' => 'Pantone 286 C', 'delta_e_value' => 3.1, 'inspector_name' => 'S. Lee'])->assertCreated()->assertJsonPath('data.result', 'fail');
    }

    public function test_digital_marketing_and_branding_agency_end_to_end(): void
    {
        $ws = $this->registerTenant('creative@brandlab.test', 'BrandLab Agency');
        $headers = $this->headersFor($ws);

        $this->withHeaders($headers)->postJson('/api/v1/apps/agency/install')->assertOk();

        // 1. Brand Kit & Version Bump
        $bkId = $this->withHeaders($headers)->postJson('/api/v1/agency/brand-kits', [
            'client_name' => 'Boltoni Motors', 'primary_color' => '#E00000', 'secondary_color' => '#0B0D12',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/brand-kits/{$bkId}/version")->assertOk()->assertJsonPath('data.version', 'v1.1');

        // 2. Content Calendar & Client Approval
        $cId = $this->withHeaders($headers)->postJson('/api/v1/agency/content', [
            'client_name' => 'Boltoni Motors', 'channel' => 'Instagram', 'title' => 'Launch Teaser Reel',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/content/{$cId}/status", ['status' => 'approved'])->assertOk();

        // 3. Paid Media Ad Campaign & ROAS
        $adId = $this->withHeaders($headers)->postJson('/api/v1/agency/ads', [
            'client_name' => 'Boltoni Motors', 'platform' => 'Meta Ads', 'campaign_name' => 'Q4 Lead Gen',
            'ad_spend' => 2000, 'revenue_attributed' => 8000,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/ads/{$adId}/conversion", ['add_revenue' => 2000, 'add_conversions' => 4])->assertOk();
        $this->withHeaders($headers)->getJson('/api/v1/agency/overview')->assertOk()->assertJsonPath('kpis.blended_roas', 5);

        // 4. SEO Keywords & Influencer Ops
        $seoId = $this->withHeaders($headers)->postJson('/api/v1/agency/seo', ['client_name' => 'Boltoni Motors', 'keyword' => 'luxury ev suv', 'current_rank' => 12])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/seo/{$seoId}/rank", ['current_rank' => 4])->assertOk();

        $infId = $this->withHeaders($headers)->postJson('/api/v1/agency/influencers', [
            'creator_handle' => '@drive_review', 'platform' => 'YouTube', 'client_name' => 'Boltoni Motors', 'deliverable' => 'Full Test Drive Video', 'fee' => 4500,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/influencers/{$infId}/status", ['status' => 'live'])->assertOk();

        // 5. Client Retainers (auto over_serviced), Creative Briefs (+Revision & Final Approve) & Ad Pause
        $this->withHeaders($headers)->postJson("/api/v1/agency/ads/{$adId}/toggle")->assertOk()->assertJsonPath('data.status', 'paused');

        $retId = $this->withHeaders($headers)->postJson('/api/v1/agency/retainers', [
            'client_name' => 'Boltoni Motors', 'scope_tier' => 'full_service', 'monthly_fee' => 8500, 'contracted_hours' => 40, 'account_lead' => 'Maya Lin',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/retainers/{$retId}/hours", ['add_hours' => 45])->assertOk()->assertJsonPath('data.status', 'over_serviced');

        $brId = $this->withHeaders($headers)->postJson('/api/v1/agency/briefs', [
            'client_name' => 'Boltoni Motors', 'title' => 'Global Rebrand System', 'asset_type' => 'Brand Identity', 'designer' => 'Leo Kim',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/agency/briefs/{$brId}/update", ['action' => 'revision'])->assertOk()->assertJsonPath('data.revision_round', 2);
        $this->withHeaders($headers)->postJson("/api/v1/agency/briefs/{$brId}/update", ['action' => 'approve'])->assertOk()->assertJsonPath('data.status', 'final_approved');
    }

    public function test_it_software_app_web_and_cybersecurity_erp_end_to_end(): void
    {
        $ws = $this->registerTenant('cto@cyberdev.test', 'CyberDev Solutions');
        $headers = $this->headersFor($ws);

        $this->withHeaders($headers)->postJson('/api/v1/apps/itstudio/install')->assertOk();

        // 1. Agile Sprint & Story-Point Velocity
        $spId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/sprints', [
            'project_name' => 'FinTech Mobile App', 'sprint_goal' => 'Biometric Auth & Ledger Sync', 'committed_points' => 30,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/sprints/{$spId}/update", ['add_points' => 30])->assertOk()->assertJsonPath('data.status', 'completed');

        // 2. QA Bug & App/Web Release
        $bgId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/bugs', [
            'project_name' => 'FinTech Mobile App', 'title' => 'Crash on Android 15 cold start', 'platform' => 'android', 'severity' => 'critical',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/bugs/{$bgId}/status", ['status' => 'closed'])->assertOk();

        $relId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/releases', [
            'project_name' => 'FinTech Mobile App', 'version_tag' => 'v3.1.0', 'platform' => 'android', 'changelog' => 'Fixed Android 15 crash',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/releases/{$relId}/status", ['status' => 'deployed'])->assertOk();

        // 3. Cybersecurity VAPT (CVSS 9.4 -> critical) & Client Domain/SSL Renewal
        $secId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/security', [
            'client_or_asset' => 'api.fintech.io', 'vulnerability' => 'Broken Object Level Authorization', 'cve_or_owasp' => 'OWASP-API1', 'cvss_score' => 9.4,
        ])->assertCreated()->assertJsonPath('data.severity', 'critical')->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/security/{$secId}/status", ['status' => 'retested_closed'])->assertOk();

        $domId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/domains', [
            'domain_name' => 'app.fintech.io', 'client_name' => 'FinTech Corp', 'ssl_status' => 'expiring_soon',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/domains/{$domId}/renew")->assertOk()->assertJsonPath('data.ssl_status', 'valid');

        // 4. CI/CD Pipelines, Cloud FinOps, SOC Threat Response & Managed SLAs
        $pipeId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/pipelines', ['repo_name' => 'fintech/mobile-app', 'branch' => 'main', 'coverage_pct' => 91])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/pipelines/{$pipeId}/trigger")->assertOk()->assertJsonPath('data.deploy_count', 2);

        $cldId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/cloud', ['client_name' => 'FinTech Corp', 'provider' => 'AWS', 'resource_type' => 'EKS Cluster', 'monthly_cost' => 1800])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/cloud/{$cldId}/toggle")->assertOk()->assertJsonPath('data.status', 'stopped');

        $socId = $this->withHeaders($headers)->postJson('/api/v1/itstudio/soc', ['client_or_host' => 'api.fintech.io', 'threat_type' => 'DDoS Attack', 'severity' => 'critical', 'source_ip' => '185.220.101.4'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/itstudio/soc/{$socId}/status", ['status' => 'contained'])->assertOk();

        $this->withHeaders($headers)->postJson('/api/v1/itstudio/slas', ['client_name' => 'FinTech Corp', 'plan_name' => '24x7 Managed SOC', 'response_sla_mins' => 15, 'monthly_fee' => 5500])->assertCreated();
    }

    public function test_consultancy_and_psa_erp_end_to_end(): void
    {
        $ws = $this->registerTenant('partner@advisory.test', 'Apex Advisory Partners');
        $headers = $this->headersFor($ws);

        $this->withHeaders($headers)->postJson('/api/v1/apps/consultancy/install')->assertOk();

        // 1. SOW Engagement & Consultant Utilization / Bench
        $engId = $this->withHeaders($headers)->postJson('/api/v1/consultancy/engagements', [
            'client_name' => 'Global Bank', 'title' => 'Core Banking Transformation', 'partner_lead' => 'Dr. Nair', 'contract_value' => 300000,
        ])->assertCreated()->json('data.id');

        $consId = $this->withHeaders($headers)->postJson('/api/v1/consultancy/consultants', [
            'consultant_name' => 'Elena Rostova', 'grade' => 'Principal', 'hourly_bill_rate' => 300, 'allocated_hrs' => 0,
        ])->assertCreated()->assertJsonPath('data.status', 'on_bench')->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/consultancy/consultants/{$consId}/allocation", ['allocated_hrs' => 36])->assertOk()->assertJsonPath('data.status', 'assigned');

        // 2. Advisory Milestone -> Billed (auto-updates SOW billed_amount)
        $msId = $this->withHeaders($headers)->postJson('/api/v1/consultancy/milestones', [
            'engagement_id' => $engId, 'deliverable_title' => 'Phase 1 Diagnostic Report', 'milestone_fee' => 100000,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/consultancy/milestones/{$msId}/status", ['status' => 'billed'])->assertOk();

        // 3. RFP Proposal & Client Disbursements
        $propId = $this->withHeaders($headers)->postJson('/api/v1/consultancy/proposals', [
            'client_name' => 'AeroGroup', 'title' => 'Post-Merger Integration', 'estimated_fee' => 200000, 'win_probability_pct' => 50,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/consultancy/proposals/{$propId}/decide", ['status' => 'won'])->assertOk();

        $disbId = $this->withHeaders($headers)->postJson('/api/v1/consultancy/disbursements', [
            'engagement_id' => $engId, 'consultant_name' => 'Elena Rostova', 'category' => 'Executive Flight', 'amount' => 1450,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/consultancy/disbursements/{$disbId}/invoice")->assertOk();
    }

    public function test_forty_app_industry_suite_healthcare_education_hospitality_realestate_end_to_end(): void
    {
        $ws = $this->registerTenant('enterprise40@boltoni.test', 'Boltoni Global Group');
        $headers = $this->headersFor($ws);

        foreach (['healthcare', 'education', 'hospitality', 'realestate'] as $slug) {
            $this->withHeaders($headers)->postJson("/api/v1/apps/{$slug}/install")->assertOk();
        }

        // 1. Healthcare: Patient MRN -> OPD Appointment -> Pharmacy Prescription Dispense
        $patId = $this->withHeaders($headers)->postJson('/api/v1/healthcare/patients', [
            'full_name' => 'Aarav Sharma', 'blood_group' => 'B+', 'insurance_provider' => 'Aetna',
        ])->assertCreated()->json('data.id');
        $apptId = $this->withHeaders($headers)->postJson('/api/v1/healthcare/appointments', [
            'patient_id' => $patId, 'doctor_name' => 'Dr. Priya Nair', 'department' => 'Cardiology',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/healthcare/appointments/{$apptId}/status", ['status' => 'completed'])->assertOk();
        $rxId = $this->withHeaders($headers)->postJson('/api/v1/healthcare/prescriptions', [
            'patient_id' => $patId, 'doctor_name' => 'Dr. Priya Nair', 'medication' => 'Atorvastatin 10mg', 'dosage' => '1 tab OD',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/healthcare/prescriptions/{$rxId}/dispense")->assertOk()->assertJsonPath('status', 'dispensed');

        // 2. Education: Student -> Course + Enroll -> Tuition Fee Paid
        $stuId = $this->withHeaders($headers)->postJson('/api/v1/education/students', [
            'full_name' => 'Liam Chen', 'program' => 'B.Tech AI', 'semester' => 3,
        ])->assertCreated()->json('data.id');
        $crsId = $this->withHeaders($headers)->postJson('/api/v1/education/courses', [
            'course_code' => 'AI-301', 'title' => 'Machine Learning', 'instructor' => 'Prof. Verma', 'credits' => 4,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/education/courses/{$crsId}/enroll")->assertOk()->assertJsonPath('data.enrolled_count', 1);
        $feeId = $this->withHeaders($headers)->postJson('/api/v1/education/fees', [
            'student_id' => $stuId, 'term' => 'Fall 2026', 'amount' => 4200,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/education/fees/{$feeId}/pay")->assertOk()->assertJsonPath('status', 'paid');

        // 3. Hospitality PMS: Room -> Reservation -> Check-In -> Check-Out (auto-flags room dirty) -> Mark Clean
        $roomId = $this->withHeaders($headers)->postJson('/api/v1/hospitality/rooms', [
            'room_number' => '501', 'room_type' => 'suite', 'nightly_rate' => 250,
        ])->assertCreated()->json('data.id');
        $resId = $this->withHeaders($headers)->postJson('/api/v1/hospitality/reservations', [
            'room_id' => $roomId, 'guest_name' => 'Sophia Laurent', 'nights' => 3,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/hospitality/reservations/{$resId}/status", ['status' => 'checked_in'])->assertOk();
        $this->withHeaders($headers)->postJson("/api/v1/hospitality/reservations/{$resId}/status", ['status' => 'checked_out'])->assertOk();
        $this->withHeaders($headers)->getJson('/api/v1/hospitality/overview')->assertOk()->assertJsonPath('data.kpis.dirty_rooms', 1);
        $this->withHeaders($headers)->postJson("/api/v1/hospitality/rooms/{$roomId}/housekeeping", ['housekeeping_status' => 'clean'])->assertOk();

        // 4. Real Estate & Leasing: Property Unit -> Lease (auto-leased) -> Terminate (auto-vacant)
        $unitId = $this->withHeaders($headers)->postJson('/api/v1/realestate/units', [
            'unit_code' => 'HQ-901', 'property_name' => 'Boltoni Plaza', 'unit_type' => 'office', 'monthly_rent' => 4500,
        ])->assertCreated()->json('data.id');
        $leaseId = $this->withHeaders($headers)->postJson('/api/v1/realestate/leases', [
            'unit_id' => $unitId, 'tenant_name' => 'Nova Ventures LLC', 'term_months' => 24,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->getJson('/api/v1/realestate/overview')->assertOk()->assertJsonPath('data.kpis.leased_units', 1);
        $this->withHeaders($headers)->postJson("/api/v1/realestate/leases/{$leaseId}/status", ['status' => 'terminated'])->assertOk();
        $this->withHeaders($headers)->getJson('/api/v1/realestate/overview')->assertOk()->assertJsonPath('data.kpis.vacant_units', 1);
    }

    public function test_universal_package_toolkit_v2_budgets_slas_docs_webhooks_health_score(): void
    {
        $ws = $this->registerTenant('toolkitv2@boltoni.test', 'Toolkit V2 Corp');
        $headers = $this->headersFor($ws);

        // 1. Budgets & Spend Control (auto over_budget + notification)
        $bId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/accounting/budgets', [
            'cost_center' => 'Audit & Compliance', 'fiscal_period' => 'FY2026-Q1', 'allocated_amount' => 5000,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/budgets/{$bId}/spend", ['add_spend' => 5500])
            ->assertOk()->assertJsonPath('data.status', 'over_budget');

        // 2. SLA Escalations & Resolution
        $slaId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/accounting/slas', [
            'title' => 'Month-End Close Blocker', 'severity' => 'critical', 'target_hours' => 12,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/slas/{$slaId}/status", ['status' => 'escalated'])
            ->assertOk()->assertJsonPath('data.status', 'escalated');

        // Health score reflects over_budget (-12) and escalated SLA (-15) = 73
        $this->withHeaders($headers)->getJson('/api/v1/workspace/toolkit/accounting')
            ->assertOk()
            ->assertJsonPath('over_budget_count', 1)
            ->assertJsonPath('open_slas_count', 1)
            ->assertJsonPath('health_score', 73);

        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/slas/{$slaId}/status", ['status' => 'resolved'])
            ->assertOk()->assertJsonPath('data.status', 'resolved');

        // 3. Document Vault (+0.1 version bump)
        $docId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/accounting/documents', [
            'title' => 'IFRS Close Checklist', 'doc_type' => 'sop', 'reference_url' => 'https://docs.boltoni.com/ifrs',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/documents/{$docId}/bump")
            ->assertOk()->assertJsonPath('data.version', '1.1');

        // 4. Outbound Webhooks (Test Fire + Pause)
        $whId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/accounting/webhooks', [
            'name' => 'Slack Finance Bot', 'event_trigger' => 'accounting.journal.posted', 'target_url' => 'https://hooks.slack.com/services/test',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/webhooks/{$whId}/test")
            ->assertOk()->assertJsonPath('data.delivery_count', 1);
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/accounting/webhooks/{$whId}/toggle")
            ->assertOk()->assertJsonPath('data.is_active', 0);
    }

    public function test_universal_package_toolkit_v3_ai_brief_rules_feed_and_checklists(): void
    {
        $ws = $this->registerTenant('toolkitv3@boltoni.test', 'Toolkit V3 Corp');
        $headers = $this->headersFor($ws);

        // 1. No-Code IF/THEN Automation Rule -> Simulate (auto-creates task!)
        $ruleId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/crm/rules', [
            'rule_name' => 'VIP Deal Escalation', 'trigger_event' => 'crm.deal.won', 'condition_expr' => 'amount > 50000', 'action_type' => 'create_task',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/crm/rules/{$ruleId}/simulate")
            ->assertOk()->assertJsonPath('data.trigger_count', 1);

        // 2. Team Collaboration Feed (Post + Like + Pin)
        $cmtId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/crm/comments', [
            'message' => '@sales-ops Please review Q4 enterprise pipeline handoff.', 'tag' => 'handoff',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/crm/comments/{$cmtId}/interact", ['action' => 'like'])
            ->assertOk()->assertJsonPath('data.likes_count', 1);
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/crm/comments/{$cmtId}/interact", ['action' => 'pin'])
            ->assertOk()->assertJsonPath('data.is_pinned', 1);

        // 3. SOP Checklists & Runbooks (Toggle 1 of 2 items -> 50% completion)
        $clId = $this->withHeaders($headers)->postJson('/api/v1/workspace/toolkit/crm/checklists', [
            'title' => 'Quarter-End Pipeline Audit', 'category' => 'audit', 'items' => ['Verify signed quotes', 'Sync CRM to Accounting'],
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/toolkit/crm/checklists/{$clId}/toggle-item", ['index' => 0])
            ->assertOk()->assertJsonPath('data.completion_pct', 50);

        // 4. AI Executive Brief reflects live tasks, active rules, and checklists
        $this->withHeaders($headers)->getJson('/api/v1/workspace/toolkit/crm')
            ->assertOk()
            ->assertJsonPath('open_tasks_count', 1)
            ->assertJsonPath('ai_brief.grade', 'A+');
    }

    public function test_industry_sub_modules_and_200_module_catalogue_end_to_end(): void
    {
        $ws = $this->registerTenant('submods200@boltoni.test', 'SubMods 200 Corp');
        $headers = $this->headersFor($ws);

        // Verify 600-module live operational catalogue
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules-150')
            ->assertOk()
            ->assertJsonPath('total', 600);

        foreach (['healthcare', 'education', 'hospitality', 'realestate'] as $slug) {
            $this->withHeaders($headers)->postJson("/api/v1/apps/{$slug}/install")->assertOk();
        }

        // 1. Healthcare Lab & Diagnostics sub-module
        $patId = $this->withHeaders($headers)->postJson('/api/v1/healthcare/patients', ['full_name' => 'Maya Patel'])->assertCreated()->json('data.id');
        $labId = $this->withHeaders($headers)->postJson('/api/v1/healthcare/labs', [
            'patient_id' => $patId, 'test_name' => 'Lipid Panel', 'specimen' => 'Blood',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/healthcare/labs/{$labId}/result", [
            'result_summary' => 'Cholesterol elevated', 'status' => 'critical_alert',
        ])->assertOk()->assertJsonPath('data.status', 'critical_alert');

        // 2. Education Exams & Transcripts sub-module
        $stuId = $this->withHeaders($headers)->postJson('/api/v1/education/students', ['full_name' => 'Noah Kim'])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson('/api/v1/education/exams', [
            'student_id' => $stuId, 'course_code' => 'CS-401', 'score' => 94,
        ])->assertCreated()->assertJsonPath('data.grade', 'A+');

        // 3. Hospitality Guest Folio & Room Service sub-module
        $roomId = $this->withHeaders($headers)->postJson('/api/v1/hospitality/rooms', ['room_number' => '602', 'nightly_rate' => 220])->assertCreated()->json('data.id');
        $resId = $this->withHeaders($headers)->postJson('/api/v1/hospitality/reservations', ['room_id' => $roomId, 'guest_name' => 'Elena Vance', 'nights' => 2])->assertCreated()->json('data.id');
        $folId = $this->withHeaders($headers)->postJson('/api/v1/hospitality/folios', [
            'reservation_id' => $resId, 'category' => 'spa', 'description' => 'Deep Tissue Spa', 'amount' => 140,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/hospitality/folios/{$folId}/settle")->assertOk()->assertJsonPath('data.status', 'settled');

        // 4. Real Estate Tenant Maintenance Tickets sub-module
        $unitId = $this->withHeaders($headers)->postJson('/api/v1/realestate/units', ['unit_code' => 'A-101', 'property_name' => 'Boltoni Heights', 'monthly_rent' => 2800])->assertCreated()->json('data.id');
        $tktId = $this->withHeaders($headers)->postJson('/api/v1/realestate/tickets', [
            'unit_id' => $unitId, 'category' => 'hvac', 'issue' => 'AC compressor noise', 'priority' => 'high',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/realestate/tickets/{$tktId}/status", ['status' => 'resolved'])->assertOk()->assertJsonPath('data.status', 'resolved');
    }

    public function test_sub_modules_require_parent_app_installed_except_platform_core(): void
    {
        $ws = $this->registerTenant('coreonly@boltoni.test', 'Core Only Corp');
        $headers = $this->headersFor($ws);

        // Platform-core sub-module (#001) is active by default
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules/001/records')->assertOk();

        // Uninstalled app sub-module (#007 verticals / #012 accounting) must be blocked (403)
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules/007/records')
            ->assertForbidden()
            ->assertJsonPath('error', 'parent_app_not_installed');

        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules/012/records')
            ->assertForbidden()
            ->assertJsonPath('error', 'parent_app_not_installed');

        // Installing accounting unlocks its supporting sub-modules immediately
        $this->withHeaders($headers)->postJson('/api/v1/apps/accounting/install')->assertOk();
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules/012/records')->assertOk();

        // Bulk uninstall removes selected apps cleanly (never uninstalling platform-core)
        $this->withHeaders($headers)->postJson('/api/v1/apps/crm/install')->assertOk();
        $this->withHeaders($headers)->postJson('/api/v1/apps/bulk-uninstall', [
            'slugs' => ['accounting', 'crm', 'platform-core'],
        ])->assertOk()->assertJsonPath('uninstalled_count', 2);

        // Sub-module #012 is locked again once accounting is uninstalled
        $this->withHeaders($headers)->getJson('/api/v1/workspace/modules/012/records')
            ->assertForbidden()
            ->assertJsonPath('error', 'parent_app_not_installed');
    }

    public function test_platform_core_number_series_fx_rates_and_fiscal_periods_end_to_end(): void
    {
        $ws = $this->registerTenant('corecfg@boltoni.test', 'Core Config Corp');
        $headers = $this->headersFor($ws);

        // 1. Document Numbering Series
        $this->withHeaders($headers)->postJson('/api/v1/workspace/number-series', [
            'doc_type' => 'INVOICE', 'prefix' => 'INV-', 'next_number' => 100, 'padding' => 5,
        ])->assertCreated()->assertJsonPath('data.prefix', 'INV-');

        // 2. Multi-Currency FX Rates
        $this->withHeaders($headers)->postJson('/api/v1/workspace/fx-rates', [
            'base_currency' => 'USD', 'quote_currency' => 'EUR', 'rate' => 0.925,
        ])->assertCreated()->assertJsonPath('data.quote_currency', 'EUR');

        // 3. Fiscal Period Lock / Re-Open
        $fpId = $this->withHeaders($headers)->postJson('/api/v1/workspace/fiscal-periods', [
            'period_code' => 'FY2026-Q1', 'start_date' => '2026-01-01', 'end_date' => '2026-03-31',
        ])->assertCreated()->assertJsonPath('data.status', 'open')->json('data.id');

        $this->withHeaders($headers)->postJson("/api/v1/workspace/fiscal-periods/{$fpId}/toggle")
            ->assertOk()->assertJsonPath('data.status', 'locked');

        // 4. Organization overview returns all 3 foundational Platform Core registries
        $this->withHeaders($headers)->getJson('/api/v1/workspace/organization')
            ->assertOk()
            ->assertJsonCount(1, 'number_series')
            ->assertJsonCount(1, 'fx_rates')
            ->assertJsonCount(1, 'fiscal_periods');
    }

    public function test_platform_core_leads_mail_messaging_and_notification_controls_end_to_end(): void
    {
        $ws = $this->registerTenant('corehub@boltoni.test', 'Core Hub Corp');
        $headers = $this->headersFor($ws);

        // 1. Lead Connectors (Meta, Justdial, IndiaMART) + Lead Capture + Convert
        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/connectors', [
            'provider' => 'indiamart', 'display_name' => 'IndiaMART B2B Leads', 'api_key_or_token' => 'im-key-123',
        ])->assertCreated()->assertJsonPath('data.provider', 'indiamart');

        $leadId = $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/leads', [
            'provider' => 'indiamart', 'full_name' => 'Vikram Enterprises', 'phone' => '+919876543210', 'inquiry' => 'Bulk CNC parts order',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/core-hub/leads/{$leadId}/status", ['status' => 'converted'])
            ->assertOk()->assertJsonPath('data.status', 'converted');

        // 2. Enterprise Mailing & SMTP
        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/mail-config', [
            'driver' => 'sendgrid', 'host' => 'smtp.sendgrid.net', 'port' => 587, 'from_name' => 'Boltoni Ops', 'from_email' => 'ops@boltoni.com',
        ])->assertOk()->assertJsonPath('data.driver', 'sendgrid');

        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/mail/send', [
            'recipient' => 'buyer@vikram.test', 'subject' => 'Quote Attached', 'body' => 'Thank you for your IndiaMART inquiry.',
        ])->assertCreated()->assertJsonPath('data.status', 'sent');

        // 3. Internal Team Messaging + Pin
        $msgId = $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/messages', [
            'channel' => '#sales-leads', 'body' => 'New IndiaMART bulk lead assigned!', 'priority' => 'urgent',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/core-hub/messages/{$msgId}/pin")
            ->assertOk()->assertJsonPath('data.is_pinned', 1);

        // 4. Granular Notification Controls
        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/notification-prefs', [
            'event_category' => 'Lead Captured', 'in_app_enabled' => true, 'email_enabled' => true, 'whatsapp_enabled' => true, 'webhook_enabled' => false, 'digest_mode' => 'instant',
        ])->assertOk()->assertJsonPath('data.whatsapp_enabled', 1);

        $this->withHeaders($headers)->getJson('/api/v1/workspace/core-hub')
            ->assertOk()
            ->assertJsonCount(1, 'connectors')
            ->assertJsonCount(1, 'captured_leads')
            ->assertJsonCount(1, 'mail_logs')
            ->assertJsonCount(1, 'messages')
            ->assertJsonCount(1, 'notification_prefs');

        // 5. Tax Rules, Approval Matrix, UOM Master & Holiday Calendar
        $taxId = $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/tax-rules', [
            'tax_code' => 'GST-18', 'tax_name' => 'Standard GST', 'rate_pct' => 18, 'tax_type' => 'exclusive',
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/workspace/core-hub/tax-rules/{$taxId}/toggle")->assertOk();

        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/approval-rules', [
            'module_scope' => 'procurement', 'rule_name' => 'PO above 10K', 'min_amount' => 10000, 'approver_role' => 'CFO',
        ])->assertCreated();

        $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/uoms', [
            'uom_code' => 'BOX', 'uom_name' => 'Carton Box', 'category' => 'unit', 'conversion_factor' => 12,
        ])->assertCreated();

        $holId = $this->withHeaders($headers)->postJson('/api/v1/workspace/core-hub/holidays', [
            'holiday_date' => '2026-12-25', 'name' => 'Year-End Holiday', 'region' => 'HQ',
        ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->getJson('/api/v1/workspace/core-hub')
            ->assertOk()
            ->assertJsonCount(1, 'tax_rules')
            ->assertJsonCount(1, 'approval_rules')
            ->assertJsonCount(1, 'uoms')
            ->assertJsonCount(1, 'holidays');

        $this->withHeaders($headers)->deleteJson("/api/v1/workspace/core-hub/holidays/{$holId}")->assertOk();
    }

    public function test_super_admin_governance_and_developer_diagnostics_end_to_end(): void
    {
        $ws = $this->registerTenant('opsadmin@boltoni.test', 'Ops Admin Corp');
        $headers = $this->headersFor($ws);

        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $ws['user']['id'])
            ->update(['is_super_admin' => true, 'is_developer' => true]);
        $this->app['auth']->forgetGuards();

        // 1. Super Admin Plans & MRR, Feature Flags & IP Security Rules
        $this->withHeaders($headers)->postJson('/api/v1/super-admin/plans', [
            'tenant_id' => $ws['tenant']['id'], 'plan_tier' => 'Enterprise', 'max_users' => 100, 'max_apps' => 40, 'monthly_price' => 999,
        ])->assertCreated();

        $flagId = $this->withHeaders($headers)->postJson('/api/v1/super-admin/feature-flags', [
            'flag_key' => 'ai_copilot', 'label' => 'AI Executive Copilot', 'rollout_pct' => 100,
        ])->assertCreated()->json('data.id');
        $this->withHeaders($headers)->postJson("/api/v1/super-admin/feature-flags/{$flagId}/toggle")
            ->assertOk()->assertJsonPath('data.is_enabled', 0);

        $secId = $this->withHeaders($headers)->postJson('/api/v1/super-admin/security-rules', [
            'rule_type' => 'block_ip', 'target_value' => '185.220.101.9', 'reason' => 'Automated scanner',
        ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->getJson('/api/v1/super-admin/governance')
            ->assertOk()
            ->assertJsonPath('total_mrr', 999)
            ->assertJsonCount(1, 'feature_flags')
            ->assertJsonCount(1, 'security_rules');
        $this->withHeaders($headers)->deleteJson("/api/v1/super-admin/security-rules/{$secId}")->assertOk();

        // 2. Developer Diagnostics Scanner, Outbox Replayer & SQL Snippets
        $snipId = $this->withHeaders($headers)->postJson('/api/v1/dev/sql-snippets', [
            'name' => 'Active Tenants', 'category' => 'audit', 'sql_query' => 'SELECT id, name FROM tenants LIMIT 10',
        ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->getJson('/api/v1/dev/diagnostics')
            ->assertOk()
            ->assertJsonPath('health_score', 100)
            ->assertJsonCount(1, 'sql_snippets');

        $this->withHeaders($headers)->postJson('/api/v1/dev/outbox/retry')->assertOk();
        $this->withHeaders($headers)->deleteJson("/api/v1/dev/sql-snippets/{$snipId}")->assertOk();
    }

    public function test_immutable_audit_security_center_analytics_watch_rules_and_signed_exports(): void
    {
        $ws = $this->registerTenant('auditsec@boltoni.test', 'Audit Sec Corp');
        $headers = $this->headersFor($ws);

        // 1. Create & Evaluate Security Watch Rule
        $ruleId = $this->withHeaders($headers)->postJson('/api/v1/audit/alert-rules', [
            'rule_name' => 'Monitor App Installs', 'action_pattern' => 'app', 'outcome_match' => 'any', 'severity' => 'high',
        ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->postJson("/api/v1/audit/alert-rules/{$ruleId}/evaluate")->assertOk();

        // 2. Log Compliance Export Packet
        $this->withHeaders($headers)->postJson('/api/v1/audit/exports', [
            'format' => 'signed_json', 'record_count' => 10,
        ])->assertCreated()->assertJsonPath('data.format', 'signed_json');

        // 3. Verify SHA-256 Chain Seal & Analytics
        $this->withHeaders($headers)->getJson('/api/v1/audit/analytics')
            ->assertOk()
            ->assertJsonPath('kpis.integrity_verified', true)
            ->assertJsonCount(1, 'alert_rules')
            ->assertJsonCount(1, 'exports');

        $this->withHeaders($headers)->deleteJson("/api/v1/audit/alert-rules/{$ruleId}")->assertOk();
    }

    public function test_public_and_super_admin_branding_cms_end_to_end(): void
    {
        // 1. Public branding works without authentication
        $this->getJson('/api/v1/public/branding')
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Boltoni ERP')
            ->assertJsonPath('data.primary_color', '#E00000');

        // 2. Super Admin updates logo, font, theme colors & Login CMS copy
        $ws = $this->registerTenant('brandowner@boltoni.test', 'Brand Owner Corp');
        $headers = $this->headersFor($ws);
        \Illuminate\Support\Facades\DB::table('users')->where('id', $ws['user']['id'])->update(['is_super_admin' => true]);
        $this->app['auth']->forgetGuards();

        $this->withHeaders($headers)->postJson('/api/v1/super-admin/branding', [
            'brand_name' => 'Apex Global ERP',
            'brand_subtitle' => 'Cloud Suite',
            'logo_url' => 'https://example.com/apex-logo.svg',
            'primary_color' => '#2563EB',
            'secondary_color' => '#0F172A',
            'accent_color' => '#06B6D4',
            'font_family' => 'Poppins',
            'hero_headline' => 'Next-Gen Modular Enterprise Platform',
            'login_title' => 'Welcome to Apex ERP',
            'feature_highlights' => [
                ['title' => 'Unified Finance', 'desc' => 'Real-time multi-currency ledger.'],
            ],
        ])->assertOk()->assertJsonPath('data.brand_name', 'Apex Global ERP')->assertJsonPath('data.font_family', 'Poppins');

        // 3. Public endpoint reflects live CMS update immediately
        $this->getJson('/api/v1/public/branding')
            ->assertOk()
            ->assertJsonPath('data.primary_color', '#2563EB')
            ->assertJsonPath('data.login_title', 'Welcome to Apex ERP');

        // 4. Reset restores Boltoni defaults
        $this->withHeaders($headers)->postJson('/api/v1/super-admin/branding/reset')
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Boltoni ERP');
    }
}
