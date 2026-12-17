<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vertical_activations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('bundle_slug', 64);
            $table->string('status', 24)->default('active');
            $table->json('config_json')->nullable();
            $table->timestamp('activated_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'bundle_slug'], 'vert_act_tenant_bundle_unique');
        });

        Schema::create('vertical_country_packs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('country_code', 8); // US, IN, GB, AE, DE
            $table->string('tax_regime', 40); // SALES_TAX, GST, VAT
            $table->decimal('default_tax_rate', 5, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->unsignedTinyInteger('fiscal_start_month')->default(1);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id'], 'vert_country_scope_unique');
        });

        Schema::create('pos_sales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('receipt_number', 48);
            $table->string('customer_name', 120)->default('Walk-in Customer');
            $table->string('payment_method', 32)->default('cash'); // cash, card, upi
            $table->decimal('subtotal', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->json('items_json')->nullable();
            $table->unsignedBigInteger('cashier_user_id')->nullable();
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'receipt_number'], 'pos_sales_scope_receipt_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'pos_sales_scope_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sales');
        Schema::dropIfExists('vertical_country_packs');
        Schema::dropIfExists('vertical_activations');
    }
};
