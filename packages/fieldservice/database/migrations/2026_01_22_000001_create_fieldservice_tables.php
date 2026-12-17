<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fs_dispatches', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('job_number', 48);
            $table->string('customer_site', 150);
            $table->string('technician', 120);
            $table->string('service_task', 180);
            $table->string('status', 24)->default('scheduled'); // scheduled, en_route, completed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'fs_disp_scope_idx');
        });

        Schema::create('fs_amcs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('amc_number', 48);
            $table->string('customer_name', 150);
            $table->decimal('annual_fee', 18, 4)->default(0);
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'fs_amc_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fs_amcs');
        Schema::dropIfExists('fs_dispatches');
    }
};
