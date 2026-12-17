<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('plan_code', 40);
            $table->string('name', 150);
            $table->string('billing_cycle', 30)->default('monthly');
            $table->decimal('base_price', 14, 4)->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'plan_code']);
        });

        Schema::create('bill_meters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('customer_name', 150);
            $table->string('metric_name', 100);
            $table->decimal('units_used', 14, 4)->default(0);
            $table->decimal('unit_rate', 14, 4)->default(0);
            $table->decimal('total_charge', 16, 4)->default(0);
            $table->string('status', 30)->default('unbilled');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_meters');
        Schema::dropIfExists('bill_plans');
    }
};
