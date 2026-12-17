<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agy_brand_kits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('primary_color', 20)->default('#E00000');
            $table->string('secondary_color', 20)->default('#0B0D12');
            $table->string('typography', 120)->default('Inter / Space Grotesk');
            $table->string('tone_of_voice', 180)->default('Bold, modern, authoritative');
            $table->string('version', 20)->default('v1.0');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id']);
        });

        Schema::create('agy_content_calendar', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('channel', 40)->default('Instagram'); // Instagram, LinkedIn, TikTok, YouTube, X, Blog
            $table->string('title', 180);
            $table->string('format', 40)->default('Reel / Video');
            $table->date('scheduled_date');
            $table->string('status', 30)->default('draft'); // draft, client_review, approved, published
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('agy_ad_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('platform', 40)->default('Meta Ads'); // Meta Ads, Google Ads, LinkedIn Ads, TikTok Ads
            $table->string('campaign_name', 180);
            $table->decimal('ad_spend', 16, 4)->default(0);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedInteger('conversions')->default(0);
            $table->decimal('revenue_attributed', 16, 4)->default(0);
            $table->string('status', 30)->default('active'); // active, paused, completed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('agy_seo_keywords', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('keyword', 160);
            $table->unsignedInteger('monthly_volume')->default(1000);
            $table->unsignedSmallInteger('current_rank')->default(25);
            $table->unsignedSmallInteger('target_rank')->default(3);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id']);
        });

        Schema::create('agy_influencers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('creator_handle', 120);
            $table->string('platform', 40)->default('Instagram');
            $table->unsignedInteger('followers_k')->default(50);
            $table->string('client_name', 150);
            $table->string('deliverable', 180);
            $table->decimal('fee', 14, 4)->default(0);
            $table->string('status', 30)->default('shortlisted'); // shortlisted, contracted, live, paid
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agy_influencers');
        Schema::dropIfExists('agy_seo_keywords');
        Schema::dropIfExists('agy_ad_campaigns');
        Schema::dropIfExists('agy_content_calendar');
        Schema::dropIfExists('agy_brand_kits');
    }
};
