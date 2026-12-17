<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('con_sites', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('site_code', 40);
            $table->string('project_name', 160);
            $table->string('client_name', 150);
            $table->string('location', 150)->default('Main Site');
            $table->decimal('contract_value', 18, 4)->default(0);
            $table->unsignedTinyInteger('completion_pct')->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'site_code']);
        });

        Schema::create('con_boq_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('site_id')->index();
            $table->string('item_code', 40);
            $table->string('description', 200);
            $table->string('unit', 20)->default('m3');
            $table->decimal('estimated_qty', 14, 4)->default(0);
            $table->decimal('actual_qty', 14, 4)->default(0);
            $table->decimal('unit_rate', 14, 4)->default(0);
            $table->decimal('estimated_total', 18, 4)->default(0);
            $table->decimal('actual_total', 18, 4)->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'site_id']);
        });

        Schema::create('con_daily_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('site_id')->index();
            $table->date('log_date');
            $table->string('supervisor', 120);
            $table->unsignedInteger('manpower_count')->default(0);
            $table->string('weather', 60)->default('Clear');
            $table->text('work_summary');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'site_id']);
        });

        Schema::create('con_rfis', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('rfi_number', 40);
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->string('subject', 200);
            $table->string('discipline', 40)->default('structural');
            $table->string('priority', 20)->default('high');
            $table->text('response_text')->nullable();
            $table->string('status', 30)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'rfi_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('con_rfis');
        Schema::dropIfExists('con_daily_logs');
        Schema::dropIfExists('con_boq_items');
        Schema::dropIfExists('con_sites');
    }
};
