<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('package_budgets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('cost_center', 140);
            $table->string('fiscal_period', 40)->default('FY2026');
            $table->decimal('allocated_amount', 14, 4)->default(0);
            $table->decimal('spent_amount', 14, 4)->default(0);
            $table->string('status', 24)->default('on_track');
            $table->timestamps();
        });

        Schema::create('package_slas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('title', 200);
            $table->string('severity', 24)->default('medium');
            $table->unsignedInteger('target_hours')->default(24);
            $table->string('owner', 120)->nullable();
            $table->string('status', 24)->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('package_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('title', 180);
            $table->string('doc_type', 32)->default('sop');
            $table->string('version', 20)->default('1.0');
            $table->string('reference_url', 300)->nullable();
            $table->string('owner', 120)->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamps();
        });

        Schema::create('package_webhooks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('name', 140);
            $table->string('event_trigger', 120)->default('record.updated');
            $table->string('target_url', 300);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('delivery_count')->default(0);
            $table->timestamp('last_fired_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_webhooks');
        Schema::dropIfExists('package_documents');
        Schema::dropIfExists('package_slas');
        Schema::dropIfExists('package_budgets');
    }
};
