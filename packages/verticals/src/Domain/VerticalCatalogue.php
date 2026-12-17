<?php

declare(strict_types=1);

namespace Nubicus\Verticals\Domain;

/**
 * SRA.pdf Pages 29-38: Industry Application Bundles, Country Packs, and 150-Module Family Map.
 */
final class VerticalCatalogue
{
    /**
     * @return list<array{slug: string, name: string, required_apps: list<string>, extensions: list<string>, regulated: bool}>
     */
    public static function bundles(): array
    {
        return [
            [
                'slug' => 'retail-supermarket',
                'name' => 'Retail / Supermarket',
                'required_apps' => ['accounting', 'inventory', 'crm', 'verticals'],
                'extensions' => ['Store POS Checkout', 'Promotions & Loyalty', 'Expiry & Shelf Replenishment'],
                'regulated' => false,
            ],
            [
                'slug' => 'manufacturing-industrial',
                'name' => 'Manufacturing / Industrial',
                'required_apps' => ['accounting', 'inventory', 'manufacturing', 'assets'],
                'extensions' => ['BOM & Routing', 'Shop-Floor Work Orders', 'QMS & Equipment Maintenance'],
                'regulated' => false,
            ],
            [
                'slug' => 'it-saas-consultancy',
                'name' => 'IT / SaaS / Consultancy',
                'required_apps' => ['accounting', 'crm', 'hrms', 'projects'],
                'extensions' => ['Projects & Timesheets', 'Recurring Billing', 'SLA Helpdesk Support'],
                'regulated' => false,
            ],
            [
                'slug' => 'healthcare-hospital',
                'name' => 'Healthcare / Hospital',
                'required_apps' => ['accounting', 'hrms', 'inventory', 'assets'],
                'extensions' => ['Patient Registry', 'OPD/IPD & Pharmacy Stock', 'Clinical Compliance & Claims'],
                'regulated' => true,
            ],
            [
                'slug' => 'education-campus',
                'name' => 'Education / Campus',
                'required_apps' => ['accounting', 'hrms', 'crm', 'assets'],
                'extensions' => ['Admissions & SIS', 'Fee Billing', 'Campus Facility & Library Assets'],
                'regulated' => false,
            ],
            [
                'slug' => 'construction-infrastructure',
                'name' => 'Construction / Infrastructure',
                'required_apps' => ['accounting', 'inventory', 'projects', 'assets'],
                'extensions' => ['BOQ & Estimation', 'Site Material Issue', 'Progress Billing & Equipment'],
                'regulated' => false,
            ],
            [
                'slug' => 'hospitality-hotels',
                'name' => 'Hospitality / Hotels',
                'required_apps' => ['accounting', 'hrms', 'inventory', 'verticals'],
                'extensions' => ['Property & Reservations', 'Housekeeping Shifts', 'Restaurant POS'],
                'regulated' => false,
            ],
            [
                'slug' => 'logistics-transportation',
                'name' => 'Logistics / Transportation',
                'required_apps' => ['accounting', 'inventory', 'assets', 'crm'],
                'extensions' => ['Consignment & Freight', 'Fleet Maintenance', 'Proof of Delivery'],
                'regulated' => false,
            ],
            [
                'slug' => 'real-estate-property',
                'name' => 'Real Estate / Property',
                'required_apps' => ['accounting', 'crm', 'projects', 'assets'],
                'extensions' => ['Units & Bookings', 'Lease & Rent Schedules', 'Facility Maintenance'],
                'regulated' => false,
            ],
            [
                'slug' => 'food-restaurant',
                'name' => 'Food / Restaurant',
                'required_apps' => ['accounting', 'inventory', 'manufacturing', 'verticals'],
                'extensions' => ['Recipe & Yield BOM', 'Cold Chain & Expiry', 'Table / Kitchen POS'],
                'regulated' => true,
            ],
        ];
    }

    /**
     * @return list<array{country_code: string, name: string, tax_regime: string, default_tax_rate: float, currency: string, fiscal_start_month: int}>
     */
    public static function countryPacks(): array
    {
        return [
            ['country_code' => 'US', 'name' => 'United States', 'tax_regime' => 'SALES_TAX', 'default_tax_rate' => 8.25, 'currency' => 'USD', 'fiscal_start_month' => 1],
            ['country_code' => 'IN', 'name' => 'India (GST)', 'tax_regime' => 'GST', 'default_tax_rate' => 18.00, 'currency' => 'INR', 'fiscal_start_month' => 4],
            ['country_code' => 'GB', 'name' => 'United Kingdom (VAT)', 'tax_regime' => 'VAT', 'default_tax_rate' => 20.00, 'currency' => 'GBP', 'fiscal_start_month' => 4],
            ['country_code' => 'AE', 'name' => 'United Arab Emirates (VAT)', 'tax_regime' => 'VAT', 'default_tax_rate' => 5.00, 'currency' => 'AED', 'fiscal_start_month' => 1],
            ['country_code' => 'DE', 'name' => 'European Union / Germany (VAT)', 'tax_regime' => 'VAT', 'default_tax_rate' => 19.00, 'currency' => 'EUR', 'fiscal_start_month' => 1],
        ];
    }

    /**
     * Master 150-module product family summary mapped to owning packages (SRA.pdf Pages 29-36).
     *
     * @return list<array{family: string, module_range: string, count: int, owning_app: string, highlights: string}>
     */
    public static function masterModuleFamilies(): array
    {
        return [
            ['family' => 'Core, Administration & Finance', 'module_range' => '001–025', 'count' => 25, 'owning_app' => 'accounting', 'highlights' => 'Company/Branch/Dept, Identity, Audit, GL, AP/AR, Treasury, Tax, Multi-Currency'],
            ['family' => 'Human Resources & Payroll', 'module_range' => '026–044', 'count' => 19, 'owning_app' => 'hrms', 'highlights' => 'ATS, Onboarding, Employees, Attendance, Leave, Shifts, Payroll, Performance, LMS'],
            ['family' => 'Customer, Sales & Purchasing', 'module_range' => '045–070', 'count' => 26, 'owning_app' => 'crm', 'highlights' => 'Leads, Customers, Opportunities, Quotes, Orders, POS, Subscriptions, Procurement PO/GRN'],
            ['family' => 'Supply Chain & Warehouse', 'module_range' => '071–085', 'count' => 15, 'owning_app' => 'inventory', 'highlights' => 'SKU Master, Stock Ledger, WMS Bins, Transfers, Serial/Batch, Reorder, Fleet/TMS'],
            ['family' => 'Manufacturing & Projects', 'module_range' => '086–112', 'count' => 27, 'owning_app' => 'manufacturing', 'highlights' => 'BOM, MRP, MES, Work Orders, QMS, Scrap, Projects, Timesheets, Billing, Helpdesk/SLA'],
            ['family' => 'Asset, Facility & Governance', 'module_range' => '113–130', 'count' => 18, 'owning_app' => 'assets', 'highlights' => 'EAM, Equipment, Facility, ITAM, Lease, Legal, Compliance, Risk, EHS, ESG'],
            ['family' => 'Productivity & Enterprise BI', 'module_range' => '131–140', 'count' => 10, 'owning_app' => 'assets', 'highlights' => 'DMS, Workflow Automation, Notifications, Signatures, Form/Report Builder, BI'],
            ['family' => 'Technology, Platform & AI', 'module_range' => '141–150', 'count' => 10, 'owning_app' => 'platform-core', 'highlights' => 'ITSM, Integration Outbox/Webhooks, AI Assistant, IDP, IoT, SaaS Entitlements'],
        ];
    }
}
