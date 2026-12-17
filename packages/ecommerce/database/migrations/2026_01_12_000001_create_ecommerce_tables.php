<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecom_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('order_number', 48);
            $table->string('customer_name', 150);
            $table->string('channel', 40)->default('web');
            $table->decimal('total_amount', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('paid'); // pending, paid, shipped, delivered
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'ecom_ord_scope_idx');
        });

        Schema::create('ecom_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('customer_name', 150);
            $table->string('plan_name', 100);
            $table->decimal('monthly_price', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'ecom_sub_scope_idx');
        });

        Schema::create('ecom_coupons', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 40);
            $table->decimal('discount_percent', 5, 2);
            $table->unsignedInteger('redemptions')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'ecom_cpn_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecom_coupons');
        Schema::dropIfExists('ecom_subscriptions');
        Schema::dropIfExists('ecom_orders');
    }
};
