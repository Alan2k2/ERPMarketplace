<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_contractors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sub_code', 40);
            $table->string('company_name', 160);
            $table->string('trade', 50)->default('civil');
            $table->decimal('contract_value', 18, 4)->default(0);
            $table->decimal('retention_pct', 5, 2)->default(5.00);
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'sub_code']);
        });

        Schema::create('sub_ra_bills', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('ra_number', 40);
            $table->unsignedBigInteger('subcontractor_id')->index();
            $table->string('site_name', 150);
            $table->decimal('work_certified_amount', 18, 4)->default(0);
            $table->decimal('retention_held', 18, 4)->default(0);
            $table->decimal('net_payable', 18, 4)->default(0);
            $table->string('status', 30)->default('submitted');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'ra_number']);
        });

        Schema::create('sub_equipment_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('site_name', 150);
            $table->string('equipment_name', 150);
            $table->string('operator_name', 120);
            $table->decimal('hours_used', 10, 2)->default(0);
            $table->decimal('hourly_rate', 12, 4)->default(0);
            $table->decimal('total_cost', 16, 4)->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_equipment_logs');
        Schema::dropIfExists('sub_ra_bills');
        Schema::dropIfExists('sub_contractors');
    }
};
