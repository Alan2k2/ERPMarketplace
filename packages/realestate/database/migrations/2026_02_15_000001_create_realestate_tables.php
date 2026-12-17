<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('re_units', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('unit_code', 32);
            $table->string('property_name', 140);
            $table->string('unit_type', 40)->default('apartment');
            $table->unsignedInteger('area_sqft')->default(1000);
            $table->decimal('monthly_rent', 14, 4)->default(0);
            $table->string('status', 24)->default('vacant');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'unit_code']);
        });

        Schema::create('re_leases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('lease_number', 40);
            $table->unsignedBigInteger('unit_id')->index();
            $table->string('tenant_name', 140);
            $table->date('start_date');
            $table->unsignedInteger('term_months')->default(12);
            $table->decimal('monthly_rent', 14, 4)->default(0);
            $table->decimal('deposit_amount', 14, 4)->default(0);
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'lease_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('re_leases');
        Schema::dropIfExists('re_units');
    }
};
