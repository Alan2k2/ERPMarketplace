<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('core_number_series', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('doc_type', 64);
            $table->string('prefix', 24);
            $table->unsignedInteger('next_number')->default(1);
            $table->unsignedInteger('padding')->default(5);
            $table->string('reset_cycle', 24)->default('yearly');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'doc_type']);
        });

        Schema::create('core_fx_rates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('base_currency', 3)->default('USD');
            $table->string('quote_currency', 3);
            $table->decimal('rate', 16, 6)->default(1);
            $table->date('effective_date');
            $table->timestamps();
        });

        Schema::create('core_fiscal_periods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('period_code', 32);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'period_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core_fiscal_periods');
        Schema::dropIfExists('core_fx_rates');
        Schema::dropIfExists('core_number_series');
    }
};
