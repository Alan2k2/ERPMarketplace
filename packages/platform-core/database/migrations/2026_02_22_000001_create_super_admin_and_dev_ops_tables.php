<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sa_tenant_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->unique();
            $table->string('plan_tier', 40)->default('Enterprise'); // Starter, Growth, Enterprise, Unlimited
            $table->unsignedInteger('max_users')->default(50);
            $table->unsignedInteger('max_apps')->default(40);
            $table->unsignedInteger('storage_gb')->default(100);
            $table->decimal('monthly_price', 12, 2)->default(499.00);
            $table->string('billing_status', 24)->default('active'); // active, trial, past_due
            $table->timestamps();
        });

        Schema::create('sa_feature_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('flag_key', 80)->unique();
            $table->string('label', 140);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('rollout_pct')->default(100);
            $table->string('description', 240)->nullable();
            $table->timestamps();
        });

        Schema::create('sa_security_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_type', 32)->default('block_ip'); // block_ip, allow_ip, rate_limit
            $table->string('target_value', 160);
            $table->string('reason', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('dev_sql_snippets', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('category', 48)->default('diagnostics');
            $table->text('sql_query');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dev_sql_snippets');
        Schema::dropIfExists('sa_security_rules');
        Schema::dropIfExists('sa_feature_flags');
        Schema::dropIfExists('sa_tenant_plans');
    }
};
