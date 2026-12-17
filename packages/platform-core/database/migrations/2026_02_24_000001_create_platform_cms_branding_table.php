<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_cms_branding', function (Blueprint $table): void {
            $table->id();
            $table->string('brand_name', 120)->default('Boltoni ERP');
            $table->string('brand_subtitle', 120)->default('ERP Marketplace');
            $table->longText('logo_url')->nullable();
            $table->string('primary_color', 24)->default('#E00000');
            $table->string('secondary_color', 24)->default('#0B0D12');
            $table->string('accent_color', 24)->default('#10B981');
            $table->string('font_family', 80)->default('Inter');
            $table->string('hero_badge', 160)->default('Boltoni ERP Marketplace • Enterprise SaaS');
            $table->string('hero_headline', 240)->default('Independent Business Applications. One Unified Enterprise Core.');
            $table->text('hero_description')->nullable();
            $table->string('login_title', 160)->default('Sign in to your workspace');
            $table->string('login_subtitle', 240)->default('Access your Executive Dashboard, 600 modules, and active business apps.');
            $table->string('signup_title', 160)->default('Create your ERP workspace');
            $table->string('signup_subtitle', 240)->default('Launch a multi-tenant workspace with Platform Core & 40 installable ERP apps.');
            $table->string('announcement_banner', 300)->nullable();
            $table->string('footer_text', 240)->default('Strict Multi-Tenant Isolation • Role-Based Access Control • Immutable Ledger & Audit Trail • Outbox Event Fabric');
            $table->longText('feature_highlights_json')->nullable();
            $table->longText('custom_css')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_cms_branding');
    }
};
