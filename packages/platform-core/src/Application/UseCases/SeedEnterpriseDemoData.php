<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Application\UseCases;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Nubicus\Accounting\Application\DTOs\PostJournalCommand;
use Nubicus\Accounting\Application\UseCases\PostJournal;
use Nubicus\Accounting\Domain\ValueObjects\JournalLineInput;
use Nubicus\Accounting\Infrastructure\Persistence\Models\AccountModel;
use Nubicus\PlatformCore\Domain\ValueObjects\TenantContext;

/**
 * Seeds realistic cross-module enterprise data for the active tenant & company
 * so dashboards, financial statements, Kanban boards, and analytics immediately showcase real activity.
 */
final class SeedEnterpriseDemoData
{
    public function __construct(
        private readonly InstallApplication $installApp,
    ) {}

    /**
     * @return array<string, int>
     */
    public function execute(TenantContext $ctx): array
    {
        $t = $ctx->tenantId;
        $c = $ctx->companyId;
        $now = Carbon::now('UTC');
        $today = $now->format('Y-m-d');
        $counts = [];

        // Ensure all 40 installable suite apps are entitled & installed
        $apps = [
            'accounting', 'crm', 'hrms', 'inventory', 'manufacturing', 'projects', 'assets', 'verticals',
            'treasury', 'recruitment', 'ecommerce', 'logistics', 'dms', 'automation',
            'legal', 'facility', 'marketing', 'ehs', 'itsm',
            'procurement', 'fieldservice', 'qms', 'knowledge', 'iot',
            'billing', 'maintenance', 'plm', 'risk', 'travel', 'support',
            'construction', 'subcontract', 'printing', 'agency', 'itstudio', 'consultancy',
            'healthcare', 'education', 'hospitality', 'realestate',
        ];
        foreach ($apps as $slug) {
            DB::table('entitlements')->updateOrInsert(
                ['tenant_id' => $t, 'app_slug' => $slug],
                ['status' => 'active', 'granted_at' => $now, 'updated_at' => $now, 'created_at' => $now]
            );
            $this->installApp->execute($ctx, $slug);
        }

        // 1. Accounting: Post realistic Revenue, Expense, and Asset journals + AR/AP Invoices
        if (Schema::hasTable('acc_accounts') && DB::table('acc_journals')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $cash = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '1000')->value('id');
            $ar = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '1100')->value('id');
            $ap = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '2000')->value('id');
            $rev = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '4000')->value('id');
            $exp = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '5000')->value('id');
            $sal = AccountModel::query()->where('tenant_id', $t)->where('company_id', $c)->where('code', '5100')->value('id');

            if ($cash && $ar && $ap && $rev && $exp && $sal) {
                /** @var PostJournal $poster */
                $poster = app(PostJournal::class);
                $poster->execute(new PostJournalCommand($t, $c, $today, 'Enterprise SaaS License — Meridian Corp', 'USD', [
                    new JournalLineInput((int) $cash, '48500.0000', '0.0000', 'Wire received'),
                    new JournalLineInput((int) $rev, '0.0000', '48500.0000', 'Annual subscription revenue'),
                ], 'INV-000001', null, $ctx->userId, $ctx->correlationId));

                $poster->execute(new PostJournalCommand($t, $c, $today, 'Enterprise Implementation — Apex Logistics', 'USD', [
                    new JournalLineInput((int) $ar, '26400.0000', '0.0000', 'AR Receivable'),
                    new JournalLineInput((int) $rev, '0.0000', '26400.0000', 'Consulting revenue'),
                ], 'INV-000002', null, $ctx->userId, $ctx->correlationId));

                $poster->execute(new PostJournalCommand($t, $c, $today, 'Monthly Cloud Infrastructure & Ops', 'USD', [
                    new JournalLineInput((int) $exp, '8900.0000', '0.0000', 'AWS & Cloud Hosting'),
                    new JournalLineInput((int) $ap, '0.0000', '8900.0000', 'Vendor payable'),
                ], 'BILL-000001', null, $ctx->userId, $ctx->correlationId));

                $poster->execute(new PostJournalCommand($t, $c, $today, 'Monthly Engineering Payroll Accrual', 'USD', [
                    new JournalLineInput((int) $sal, '24000.0000', '0.0000', 'Salaries expense'),
                    new JournalLineInput((int) $cash, '0.0000', '24000.0000', 'Bank payroll disbursement'),
                ], 'PAY-2026-12', null, $ctx->userId, $ctx->correlationId));

                $counts['journals'] = 4;
            }
        }

        if (Schema::hasTable('acc_invoices') && DB::table('acc_invoices')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('acc_invoices')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'invoice_type' => 'receivable', 'invoice_number' => 'INV-000001', 'party_name' => 'Meridian Global Corp', 'issue_date' => $today, 'due_date' => $now->copy()->addDays(15)->format('Y-m-d'), 'subtotal' => '48500.0000', 'tax_amount' => '0.0000', 'total_amount' => '48500.0000', 'currency' => 'USD', 'status' => 'paid', 'paid_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'invoice_type' => 'receivable', 'invoice_number' => 'INV-000002', 'party_name' => 'Apex Logistics Group', 'issue_date' => $today, 'due_date' => $now->copy()->addDays(30)->format('Y-m-d'), 'subtotal' => '26400.0000', 'tax_amount' => '0.0000', 'total_amount' => '26400.0000', 'currency' => 'USD', 'status' => 'issued', 'paid_at' => null, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'invoice_type' => 'payable', 'invoice_number' => 'BILL-000001', 'party_name' => 'CloudScale Hosting Inc', 'issue_date' => $today, 'due_date' => $now->copy()->addDays(15)->format('Y-m-d'), 'subtotal' => '8900.0000', 'tax_amount' => '0.0000', 'total_amount' => '8900.0000', 'currency' => 'USD', 'status' => 'issued', 'paid_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);
            $counts['invoices'] = 3;
        }

        // 2. CRM Contacts & Kanban Deals
        if (Schema::hasTable('crm_deals') && DB::table('crm_deals')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $c1 = DB::table('crm_contacts')->insertGetId(['tenant_id' => $t, 'company_id' => $c, 'name' => 'Elena Vance', 'email' => 'elena@meridian.io', 'organization' => 'Meridian Global', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
            $c2 = DB::table('crm_contacts')->insertGetId(['tenant_id' => $t, 'company_id' => $c, 'name' => 'Marcus Chen', 'email' => 'mchen@apexlog.com', 'organization' => 'Apex Logistics', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);

            DB::table('crm_deals')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'contact_id' => $c1, 'title' => 'Global ERP Multi-Site License', 'stage' => 'won', 'amount' => '48500.0000', 'currency' => 'USD', 'won_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'contact_id' => $c2, 'title' => 'Supply Chain & WMS Expansion', 'stage' => 'negotiation', 'amount' => '34000.0000', 'currency' => 'USD', 'won_at' => null, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'contact_id' => $c1, 'title' => 'Retail POS 25-Store Rollout', 'stage' => 'proposal', 'amount' => '22000.0000', 'currency' => 'USD', 'won_at' => null, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'contact_id' => $c2, 'title' => 'Healthcare Clinic Suite', 'stage' => 'prospecting', 'amount' => '18500.0000', 'currency' => 'USD', 'won_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);
            $counts['deals'] = 4;
        }

        // 3. HRMS Employees
        if (Schema::hasTable('hr_employees') && DB::table('hr_employees')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('hr_employees')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'employee_code' => 'EMP-001', 'full_name' => 'Priya Nair', 'email' => 'priya@boltoni.com', 'department' => 'Engineering', 'designation' => 'Principal Architect', 'base_monthly_salary' => '8500.0000', 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'employee_code' => 'EMP-002', 'full_name' => 'David Kim', 'email' => 'david@boltoni.com', 'department' => 'Finance', 'designation' => 'Controller', 'base_monthly_salary' => '7500.0000', 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'employee_code' => 'EMP-003', 'full_name' => 'Sofia Rossi', 'email' => 'sofia@boltoni.com', 'department' => 'Operations', 'designation' => 'Supply Chain Lead', 'base_monthly_salary' => '8000.0000', 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);
            $counts['employees'] = 3;
        }

        // 4. Inventory & Treasury & E-Commerce
        if (Schema::hasTable('tr_bank_accounts') && DB::table('tr_bank_accounts')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('tr_bank_accounts')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'bank_name' => 'JP Morgan Chase', 'account_label' => 'Primary Operating ••4821', 'currency' => 'USD', 'balance' => '184500.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'bank_name' => 'HSBC Commercial', 'account_label' => 'Treasury Reserve ••9014', 'currency' => 'USD', 'balance' => '95000.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);
            DB::table('tr_budgets')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'department' => 'Engineering', 'fiscal_period' => '2026-Q4', 'allocated_amount' => '120000.0000', 'spent_amount' => '74000.0000', 'currency' => 'USD', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'department' => 'Sales & Marketing', 'fiscal_period' => '2026-Q4', 'allocated_amount' => '65000.0000', 'spent_amount' => '41200.0000', 'currency' => 'USD', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Schema::hasTable('ecom_subscriptions') && DB::table('ecom_subscriptions')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('ecom_subscriptions')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'customer_name' => 'Meridian Global', 'plan_name' => 'Enterprise Unlimited', 'monthly_price' => '2499.0000', 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'customer_name' => 'Nordic Retail AB', 'plan_name' => 'Growth Suite', 'monthly_price' => '899.0000', 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // 5. Procurement, Field Service, QMS, Knowledge & IoT
        if (Schema::hasTable('proc_suppliers') && DB::table('proc_suppliers')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $supId = DB::table('proc_suppliers')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'vendor_code' => 'VND-00001', 'name' => 'Apex Industrial Supply',
                'category' => 'Raw Materials', 'rating' => 5, 'status' => 'qualified', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('proc_requisitions')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'req_number' => 'PR-00001', 'department' => 'Manufacturing',
                'item_description' => 'Precision Alloy Bearings (500 units)', 'estimated_cost' => '6400.0000',
                'status' => 'approved', 'created_at' => $now, 'updated_at' => $now,
            ]);
            if (Schema::hasTable('proc_rfqs')) {
                DB::table('proc_rfqs')->insert([
                    'tenant_id' => $t, 'company_id' => $c, 'rfq_number' => 'RFQ-00001', 'title' => 'Q4 Packaging & Pallet Supply',
                    'supplier_id' => $supId, 'quoted_amount' => '11200.0000', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $counts['procurement'] = 3;
        }

        if (Schema::hasTable('fs_dispatches') && DB::table('fs_dispatches')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $jobId = DB::table('fs_dispatches')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'job_number' => 'FS-00001', 'customer_site' => 'Meridian HQ Data Center',
                'technician' => 'Rohan Patel', 'service_task' => 'Quarterly Chiller & UPS Preventive Service',
                'status' => 'en_route', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('fs_amcs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'amc_number' => 'AMC-00001', 'customer_name' => 'Meridian Global Corp',
                'annual_fee' => '14400.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            if (Schema::hasTable('fs_parts_usage')) {
                DB::table('fs_parts_usage')->insert([
                    'tenant_id' => $t, 'company_id' => $c, 'dispatch_id' => $jobId, 'part_sku' => 'FLT-HEPA-90',
                    'qty' => 4, 'unit_cost' => '85.0000', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $counts['fieldservice'] = 3;
        }

        if (Schema::hasTable('qms_ncrs') && DB::table('qms_ncrs')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('qms_ncrs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'ncr_number' => 'NCR-00001', 'title' => 'Batch #402 Surface Finish Deviation',
                'severity' => 'major', 'capa_action' => 'Recalibrate CNC spindle feed rate & re-inspect',
                'status' => 'capa_in_progress', 'created_at' => $now, 'updated_at' => $now,
            ]);
            if (Schema::hasTable('qms_audits')) {
                DB::table('qms_audits')->insert([
                    'tenant_id' => $t, 'company_id' => $c, 'audit_code' => 'AUD-00001', 'standard' => 'ISO 9001:2015',
                    'scope' => 'Assembly Line A & Warehouse Receiving', 'auditor' => 'Dr. Hannah Cho',
                    'score' => 94, 'status' => 'passed', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $counts['qms'] = 2;
        }

        if (Schema::hasTable('kb_articles') && DB::table('kb_articles')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('kb_articles')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'title' => 'ISO 9001 Incoming Quality Inspection SOP',
                'category' => 'SOP', 'version' => 'v1.2', 'body' => 'Verify supplier COA, sample 5% of lot, and log any deviations in QMS.',
                'status' => 'PUBLISHED', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('kb_posts')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'title' => 'Boltoni ERP 24-App Suite Live!',
                'author' => 'Executive Office', 'message' => 'All 24 enterprise modules including Procurement, QMS, Field Service, Knowledge & IoT are now live.',
                'is_pinned' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $counts['knowledge'] = 2;
        }

        if (Schema::hasTable('iot_devices') && DB::table('iot_devices')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $devId = DB::table('iot_devices')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'device_code' => 'SNS-CR-01', 'name' => 'Cold Room A Thermal Gateway',
                'sensor_type' => 'TEMPERATURE', 'status' => 'ONLINE', 'created_at' => $now, 'updated_at' => $now,
            ]);
            if (Schema::hasTable('iot_rules')) {
                DB::table('iot_rules')->insert([
                    'tenant_id' => $t, 'company_id' => $c, 'name' => 'Cold Chain Max Temp Breach',
                    'sensor_type' => 'TEMPERATURE', 'operator' => 'GT', 'threshold_value' => '8.0000',
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('iot_readings')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'device_id' => $devId, 'metric_name' => 'Ambient Temp',
                'reading_value' => '9.4000', 'unit' => '°C', 'is_alert' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $counts['iot'] = 3;
        }

        // 6. Billing, CMMS, PLM, Risk, Travel & Customer Success
        if (Schema::hasTable('bill_plans') && DB::table('bill_plans')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('bill_plans')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'plan_code' => 'PLN-0001', 'name' => 'Enterprise Metered Cloud',
                'billing_cycle' => 'monthly', 'base_price' => '1499.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('bill_meters')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'customer_name' => 'Meridian Global', 'metric_name' => 'API Requests (10k)',
                'units_used' => '240.0000', 'unit_rate' => '4.5000', 'total_charge' => '1080.0000', 'status' => 'unbilled', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('cmms_equipment') && DB::table('cmms_equipment')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $eqId = DB::table('cmms_equipment')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'asset_tag' => 'EQ-00001', 'name' => 'CNC Milling Center #4',
                'location' => 'Plant Floor B', 'criticality' => 'critical', 'status' => 'operational', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('cmms_work_orders')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'wo_number' => 'MWO-00001', 'equipment_id' => $eqId,
                'title' => 'Quarterly Spindle Lubrication & Calibration', 'wo_type' => 'preventive', 'priority' => 'high', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('plm_products') && DB::table('plm_products')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $pId = DB::table('plm_products')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'sku_code' => 'PRD-0001', 'name' => 'Boltoni Smart Gateway Pro',
                'stage' => 'pilot', 'revision' => 'Rev-B', 'owner_name' => 'Hardware R&D', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('plm_ecos')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'eco_number' => 'ECO-00001', 'product_id' => $pId,
                'title' => 'Upgrade Thermal Shielding for High-Temp Warehouses', 'reason' => 'Field reliability improvement', 'status' => 'review', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('erm_risks') && DB::table('erm_risks')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('erm_risks')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'risk_code' => 'RSK-0001', 'title' => 'Single-Region Cloud Failover Latency',
                'category' => 'cyber', 'likelihood' => 3, 'impact' => 5, 'score' => 15, 'mitigation' => 'Enable multi-region active-active replication', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('erm_controls')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'control_code' => 'CTL-0001', 'name' => 'Maker-Checker Payroll & GL Journal Approval',
                'owner_name' => 'Finance Controller', 'effectiveness' => 'effective', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('trv_requests') && DB::table('trv_requests')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $trvId = DB::table('trv_requests')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'trip_code' => 'TRV-00001', 'traveler_name' => 'Elena Vance',
                'destination' => 'Frankfurt, Germany', 'purpose' => 'European Enterprise Summit', 'estimated_budget' => '3200.0000', 'status' => 'requested', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('trv_per_diems')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'trip_id' => $trvId, 'category' => 'flight', 'amount' => '1150.0000', 'currency' => 'USD', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('cs_accounts') && DB::table('cs_accounts')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('cs_accounts')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'account_name' => 'Nordic Retail AB', 'health_score' => 54,
                'tier' => 'enterprise', 'csm_owner' => 'Alex Rivera', 'renewal_status' => 'at_risk', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('cs_warranties')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'claim_number' => 'RMA-00001', 'account_name' => 'Meridian Global',
                'product_sku' => 'SNS-CR-01', 'issue_summary' => 'Intermittent thermal probe calibration drift', 'status' => 'submitted', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 7. Construction & Subcontracting Demo Data
        if (Schema::hasTable('con_sites') && DB::table('con_sites')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $siteId = DB::table('con_sites')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'site_code' => 'SITE-0001', 'project_name' => 'Skyline Commercial Tower — Phase 1',
                'client_name' => 'Meridian Real Estate Dev', 'location' => 'Downtown Business District',
                'contract_value' => '18500000.0000', 'completion_pct' => 45, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('con_boq_items')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'site_id' => $siteId, 'item_code' => 'BOQ-0001', 'description' => 'M40 Ready-Mix Structural Concrete', 'unit' => 'm3', 'estimated_qty' => '2400.0000', 'actual_qty' => '1120.0000', 'unit_rate' => '155.0000', 'estimated_total' => '372000.0000', 'actual_total' => '173600.0000', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'site_id' => $siteId, 'item_code' => 'BOQ-0002', 'description' => 'Fe550D TMT Reinforcement Steel', 'unit' => 'MT', 'estimated_qty' => '380.0000', 'actual_qty' => '195.0000', 'unit_rate' => '890.0000', 'estimated_total' => '338200.0000', 'actual_total' => '173550.0000', 'created_at' => $now, 'updated_at' => $now],
            ]);
            DB::table('con_daily_logs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'site_id' => $siteId, 'log_date' => $today, 'supervisor' => 'Eng. Vikram Menon',
                'manpower_count' => 86, 'weather' => 'Clear 27°C', 'work_summary' => 'Level 7 podium slab concrete pour completed (180 m3); tower crane safety inspection passed.', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('con_rfis')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'rfi_number' => 'RFI-00001', 'site_id' => $siteId,
                'subject' => 'MEP chilled water riser sleeve clash at Core Wall C2', 'discipline' => 'mep', 'priority' => 'high', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('sub_contractors') && DB::table('sub_contractors')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $subId = DB::table('sub_contractors')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'sub_code' => 'SUB-0001', 'company_name' => 'Apex Structural & Rebar Co.',
                'trade' => 'steel', 'contract_value' => '1450000.0000', 'retention_pct' => '5.00', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('sub_ra_bills')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'ra_number' => 'RA-00001', 'subcontractor_id' => $subId,
                'site_name' => 'Skyline Commercial Tower — Phase 1', 'work_certified_amount' => '210000.0000',
                'retention_held' => '10500.0000', 'net_payable' => '199500.0000', 'status' => 'submitted', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('sub_equipment_logs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'site_name' => 'Skyline Commercial Tower — Phase 1',
                'equipment_name' => 'Potain Tower Crane TC-80', 'operator_name' => 'K. Sharma',
                'hours_used' => '24.00', 'hourly_rate' => '165.0000', 'total_cost' => '3960.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 8. Commercial & Packaging Printing Demo Data
        if (Schema::hasTable('prt_jobs') && DB::table('prt_jobs')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('prt_estimates')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'quote_number' => 'PRQ-00001', 'customer_name' => 'Nordic Retail AB',
                'job_title' => 'Luxury Folding Cartons — Holiday Edition', 'print_method' => 'offset', 'quantity' => 10000,
                'substrate_spec' => '350 GSM SBS Board', 'color_spec' => '4+0 CMYK + Gold Foil', 'finishing' => 'Die-Cut & Spot UV',
                'setup_plate_cost' => '450.0000', 'unit_run_cost' => '0.2800', 'margin_pct' => '30.00', 'quoted_price' => '4225.0000',
                'status' => 'quoted', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $pjId = DB::table('prt_jobs')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'job_number' => 'PJT-00001', 'customer_name' => 'Meridian Global',
                'job_title' => '2026 Corporate Product Catalog (64pp)', 'press_machine' => 'Heidelberg Speedmaster 6C',
                'quantity' => 5000, 'waste_sheets' => 120, 'color_spec' => '4+4 CMYK', 'finishing' => 'Perfect Bound + Matte Lam',
                'stage' => 'printing', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('prt_proofs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'job_id' => $pjId, 'artwork_version' => 'v2.1',
                'color_profile' => 'CMYK Coated FOGRA39', 'bleed_verified' => true, 'status' => 'pending_proof',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('prt_substrates')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'sku_code' => 'SUBS-0001', 'name' => '300 GSM Gloss Art Card (70x100cm)', 'category' => 'paper', 'gsm' => 300, 'stock_qty' => '18500.00', 'reorder_level' => '5000.00', 'unit' => 'sheets', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'sku_code' => 'SUBS-0002', 'name' => 'CMYK Process Offset Ink Set', 'category' => 'ink', 'gsm' => 0, 'stock_qty' => '12.00', 'reorder_level' => '20.00', 'unit' => 'kg', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // 9. Digital Marketing & Branding Agency Demo Data
        if (Schema::hasTable('agy_brand_kits') && DB::table('agy_brand_kits')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('agy_brand_kits')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'client_name' => 'Boltoni Global', 'primary_color' => '#E00000',
                'secondary_color' => '#0B0D12', 'typography' => 'Inter / Space Grotesk', 'tone_of_voice' => 'Executive, precise, enterprise-ready',
                'version' => 'v2.0', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('agy_content_calendar')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'client_name' => 'Boltoni Global', 'channel' => 'LinkedIn',
                'title' => 'Product Launch Carousel — 34-App Modular ERP', 'format' => 'Carousel', 'scheduled_date' => $now->copy()->addDays(2)->format('Y-m-d'),
                'status' => 'client_review', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('agy_ad_campaigns')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'client_name' => 'Nordic Retail AB', 'platform' => 'Meta Ads',
                'campaign_name' => 'Q4 Retargeting & Brand Awareness', 'ad_spend' => '4500.0000', 'impressions' => 310000,
                'clicks' => 8400, 'conversions' => 190, 'revenue_attributed' => '22500.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('agy_seo_keywords')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'client_name' => 'Boltoni Global', 'keyword' => 'modular enterprise erp saas',
                'monthly_volume' => 6800, 'current_rank' => 4, 'target_rank' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('agy_influencers')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'creator_handle' => '@techfounder_daily', 'platform' => 'YouTube',
                'followers_k' => 240, 'client_name' => 'Boltoni Global', 'deliverable' => '60s Dedicated ERP Walkthrough Integration',
                'fee' => '3200.0000', 'status' => 'contracted', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 10. IT Software, Mobile/Web App & Cybersecurity Demo Data
        if (Schema::hasTable('it_sprints') && DB::table('it_sprints')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            DB::table('it_sprints')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'sprint_code' => 'SPR-001', 'project_name' => 'Boltoni Mobile App (iOS/Android)',
                'sprint_goal' => 'Biometric SSO, Push Alerts & Offline Mode', 'tech_stack' => 'Flutter / Laravel API',
                'committed_points' => 55, 'completed_points' => 38, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('it_bugs')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'bug_code' => 'BUG-00001', 'project_name' => 'Client E-Commerce Portal',
                'title' => 'Apple Pay webhook timeout on iOS Safari 18', 'platform' => 'ios', 'severity' => 'critical',
                'assignee' => 'Priya Nair', 'status' => 'in_progress', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('it_releases')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'project_name' => 'Boltoni Mobile App', 'version_tag' => 'v2.4.0',
                'platform' => 'ios', 'environment' => 'staging', 'changelog' => 'Added biometric login and live dashboard charts',
                'status' => 'qa_review', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('it_security_audits')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'finding_code' => 'VAPT-0001', 'client_or_asset' => 'api.meridian-portal.com',
                'vulnerability' => 'Missing Rate Limit on OTP Verification Endpoint', 'cve_or_owasp' => 'OWASP-API4',
                'cvss_score' => '8.2', 'severity' => 'high', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('it_domains_ssl')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'domain_name' => 'portal.meridian-global.com', 'client_name' => 'Meridian Global',
                'hosting_provider' => 'AWS EKS + Cloudflare', 'ssl_status' => 'expiring_soon', 'uptime_pct' => '99.99',
                'renewal_date' => $now->copy()->addDays(12)->format('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 11. Consultancy & Advisory (PSA) Demo Data
        if (Schema::hasTable('cns_engagements') && DB::table('cns_engagements')->where('tenant_id', $t)->where('company_id', $c)->count() === 0) {
            $engId = DB::table('cns_engagements')->insertGetId([
                'tenant_id' => $t, 'company_id' => $c, 'sow_code' => 'SOW-0001', 'client_name' => 'Meridian Global',
                'title' => 'Global Operating Model & ERP Transformation', 'practice_area' => 'Strategy & Digital',
                'billing_model' => 'fixed_fee', 'partner_lead' => 'Dr. Aravind Nair', 'contract_value' => '420000.0000',
                'billed_amount' => '140000.0000', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('cns_consultants')->insert([
                ['tenant_id' => $t, 'company_id' => $c, 'consultant_name' => 'Claire Dubois', 'grade' => 'Principal', 'practice_area' => 'Strategy & Digital', 'hourly_bill_rate' => '320.0000', 'weekly_capacity_hrs' => '40.00', 'allocated_hrs' => '36.00', 'status' => 'assigned', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $t, 'company_id' => $c, 'consultant_name' => 'Rohan Verma', 'grade' => 'Senior Consultant', 'practice_area' => 'Finance Advisory', 'hourly_bill_rate' => '210.0000', 'weekly_capacity_hrs' => '40.00', 'allocated_hrs' => '0.00', 'status' => 'on_bench', 'created_at' => $now, 'updated_at' => $now],
            ]);
            DB::table('cns_milestones')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'engagement_id' => $engId, 'deliverable_title' => 'Phase 2 Target Operating Model Board Deck',
                'milestone_fee' => '140000.0000', 'due_date' => $now->copy()->addDays(10)->format('Y-m-d'), 'status' => 'client_review', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('cns_proposals')->insert([
                'tenant_id' => $t, 'company_id' => $c, 'proposal_code' => 'RFP-0001', 'client_name' => 'Apex Logistics Group',
                'title' => 'Supply Chain Cost Optimization Advisory', 'practice_area' => 'Operations', 'estimated_fee' => '280000.0000',
                'win_probability_pct' => 70, 'status' => 'shortlisted', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return $counts;
    }
}
