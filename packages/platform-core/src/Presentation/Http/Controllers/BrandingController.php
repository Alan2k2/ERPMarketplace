<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class BrandingController
{
    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand_name' => 'Boltoni ERP',
            'brand_subtitle' => 'ERP Marketplace',
            'logo_url' => 'https://boltoni.com/images/logo/boltonilogo-01.svg',
            'primary_color' => '#E00000',
            'secondary_color' => '#0B0D12',
            'accent_color' => '#10B981',
            'font_family' => 'Inter',
            'hero_badge' => 'Boltoni ERP Marketplace • Enterprise SaaS',
            'hero_headline' => 'Independent Business Applications. One Unified Enterprise Core.',
            'hero_description' => 'Activate any combination of 40 modular ERP applications and 600 enterprise functions per workspace — backed by strict multi-tenant isolation, RBAC, and double-entry financial integrity.',
            'login_title' => 'Sign in to your workspace',
            'login_subtitle' => 'Access your Executive Dashboard, 600 modules, and active business apps.',
            'signup_title' => 'Create your ERP workspace',
            'signup_subtitle' => 'Launch a multi-tenant workspace with Platform Core & 40 installable ERP apps.',
            'announcement_banner' => '',
            'footer_text' => 'Strict Multi-Tenant Isolation • Role-Based Access Control • Immutable Ledger & Audit Trail • Outbox Event Fabric',
            'feature_highlights' => [
                ['title' => 'Finance, Accounting & Treasury', 'desc' => 'General Ledger, AR/AP Invoices, P&L, Balance Sheet, Budgets, Bank Accounts & Country Tax Packs.'],
                ['title' => 'CRM, E-Commerce & Retail POS', 'desc' => 'Visual Kanban Deal Pipeline, Leads, Recurring Subscriptions (MRR), Coupons & POS Checkout.'],
                ['title' => 'HRMS, Payroll, ATS & LMS', 'desc' => 'Employees, Attendance, Leaves, Maker-Checker Payroll Runs, Recruitment Pipeline & Training.'],
                ['title' => 'Inventory, Manufacturing & TMS', 'desc' => 'Authoritative Stock Ledger, PO Goods Receipt, BOM, Work Orders, QMS & Fleet Shipments.'],
                ['title' => 'Projects, Helpdesk & Assets', 'desc' => 'Billable Timesheets, SLA Tickets, Fixed Asset Depreciation, Compliance (GRC) & Executive BI.'],
                ['title' => 'AI Assistant, DMS & Industry Verticals', 'desc' => 'Authorized AI Queries, E-Sign Document Vault, Signed Webhooks & 600-Module Enterprise Catalogue.'],
            ],
            'custom_css' => '',
        ];
    }

    public function show(): JsonResponse
    {
        $defaults = self::defaults();
        if (! Schema::hasTable('platform_cms_branding')) {
            return response()->json(['data' => $defaults]);
        }

        $row = DB::table('platform_cms_branding')->first();
        if (! $row) {
            return response()->json(['data' => $defaults]);
        }

        $highlights = json_decode((string) ($row->feature_highlights_json ?? ''), true);

        return response()->json([
            'data' => [
                'brand_name' => $row->brand_name ?: $defaults['brand_name'],
                'brand_subtitle' => $row->brand_subtitle ?: $defaults['brand_subtitle'],
                'logo_url' => $row->logo_url ?: $defaults['logo_url'],
                'primary_color' => $row->primary_color ?: $defaults['primary_color'],
                'secondary_color' => $row->secondary_color ?: $defaults['secondary_color'],
                'accent_color' => $row->accent_color ?: $defaults['accent_color'],
                'font_family' => $row->font_family ?: $defaults['font_family'],
                'hero_badge' => $row->hero_badge ?: $defaults['hero_badge'],
                'hero_headline' => $row->hero_headline ?: $defaults['hero_headline'],
                'hero_description' => $row->hero_description ?: $defaults['hero_description'],
                'login_title' => $row->login_title ?: $defaults['login_title'],
                'login_subtitle' => $row->login_subtitle ?: $defaults['login_subtitle'],
                'signup_title' => $row->signup_title ?: $defaults['signup_title'],
                'signup_subtitle' => $row->signup_subtitle ?: $defaults['signup_subtitle'],
                'announcement_banner' => (string) ($row->announcement_banner ?? ''),
                'footer_text' => $row->footer_text ?: $defaults['footer_text'],
                'feature_highlights' => is_array($highlights) && count($highlights) > 0 ? $highlights : $defaults['feature_highlights'],
                'custom_css' => (string) ($row->custom_css ?? ''),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $v = $request->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'brand_subtitle' => ['nullable', 'string', 'max:120'],
            'logo_url' => ['nullable', 'string', 'max:500000'],
            'primary_color' => ['required', 'string', 'max:24'],
            'secondary_color' => ['required', 'string', 'max:24'],
            'accent_color' => ['required', 'string', 'max:24'],
            'font_family' => ['required', 'string', 'max:80'],
            'hero_badge' => ['nullable', 'string', 'max:160'],
            'hero_headline' => ['required', 'string', 'max:240'],
            'hero_description' => ['nullable', 'string', 'max:1000'],
            'login_title' => ['nullable', 'string', 'max:160'],
            'login_subtitle' => ['nullable', 'string', 'max:240'],
            'signup_title' => ['nullable', 'string', 'max:160'],
            'signup_subtitle' => ['nullable', 'string', 'max:240'],
            'announcement_banner' => ['nullable', 'string', 'max:300'],
            'footer_text' => ['nullable', 'string', 'max:240'],
            'feature_highlights' => ['nullable', 'array', 'max:8'],
            'feature_highlights.*.title' => ['required_with:feature_highlights', 'string', 'max:120'],
            'feature_highlights.*.desc' => ['required_with:feature_highlights', 'string', 'max:300'],
            'custom_css' => ['nullable', 'string', 'max:20000'],
        ]);

        $now = now('UTC');
        $payload = [
            'brand_name' => trim($v['brand_name']),
            'brand_subtitle' => trim((string) ($v['brand_subtitle'] ?? 'ERP Marketplace')),
            'logo_url' => $v['logo_url'] ?? self::defaults()['logo_url'],
            'primary_color' => trim($v['primary_color']),
            'secondary_color' => trim($v['secondary_color']),
            'accent_color' => trim($v['accent_color']),
            'font_family' => trim($v['font_family']),
            'hero_badge' => trim((string) ($v['hero_badge'] ?? '')),
            'hero_headline' => trim($v['hero_headline']),
            'hero_description' => trim((string) ($v['hero_description'] ?? '')),
            'login_title' => trim((string) ($v['login_title'] ?? 'Sign in to your workspace')),
            'login_subtitle' => trim((string) ($v['login_subtitle'] ?? '')),
            'signup_title' => trim((string) ($v['signup_title'] ?? 'Create your ERP workspace')),
            'signup_subtitle' => trim((string) ($v['signup_subtitle'] ?? '')),
            'announcement_banner' => trim((string) ($v['announcement_banner'] ?? '')),
            'footer_text' => trim((string) ($v['footer_text'] ?? '')),
            'feature_highlights_json' => isset($v['feature_highlights']) ? json_encode(array_values($v['feature_highlights'])) : null,
            'custom_css' => (string) ($v['custom_css'] ?? ''),
            'updated_at' => $now,
        ];

        $existing = DB::table('platform_cms_branding')->first();
        if ($existing) {
            DB::table('platform_cms_branding')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = $now;
            DB::table('platform_cms_branding')->insert($payload);
        }

        return $this->show();
    }

    public function reset(): JsonResponse
    {
        if (Schema::hasTable('platform_cms_branding')) {
            DB::table('platform_cms_branding')->truncate();
        }

        return $this->show();
    }
}
