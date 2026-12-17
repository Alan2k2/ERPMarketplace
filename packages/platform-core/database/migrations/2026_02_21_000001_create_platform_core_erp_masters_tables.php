<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('core_tax_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('tax_code', 32);
            $table->string('tax_name', 120);
            $table->decimal('rate_pct', 8, 4)->default(0);
            $table->string('tax_type', 24)->default('exclusive'); // exclusive, inclusive
            $table->string('region', 64)->default('Global');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'tax_code']);
        });

        Schema::create('core_approval_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('module_scope', 48)->default('ALL');
            $table->string('rule_name', 140);
            $table->decimal('min_amount', 14, 4)->default(0);
            $table->string('approver_role', 80);
            $table->string('backup_delegate', 120)->nullable();
            $table->unsignedInteger('sla_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('core_uoms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('uom_code', 24);
            $table->string('uom_name', 80);
            $table->string('category', 32)->default('unit'); // unit, weight, length, area, volume, time
            $table->decimal('conversion_factor', 14, 6)->default(1);
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'uom_code']);
        });

        Schema::create('core_holidays', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->date('holiday_date');
            $table->string('name', 140);
            $table->string('region', 64)->default('HQ');
            $table->boolean('is_recurring')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core_holidays');
        Schema::dropIfExists('core_uoms');
        Schema::dropIfExists('core_approval_rules');
        Schema::dropIfExists('core_tax_rules');
    }
};
