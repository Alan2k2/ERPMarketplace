<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_custom_fields', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('field_name', 120);
            $table->string('field_type', 30)->default('text'); // text, number, date, boolean
            $table->string('field_value', 500)->nullable();
            $table->boolean('is_required')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug']);
        });

        Schema::create('package_schedules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('job_name', 160);
            $table->string('frequency', 30)->default('daily'); // daily, weekly, monthly
            $table->string('action_summary', 240);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('run_count')->default(0);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_schedules');
        Schema::dropIfExists('package_custom_fields');
    }
};
