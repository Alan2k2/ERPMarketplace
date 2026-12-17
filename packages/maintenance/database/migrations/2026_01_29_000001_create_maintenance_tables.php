<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmms_equipment', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('asset_tag', 40);
            $table->string('name', 160);
            $table->string('location', 120)->default('Main Plant');
            $table->string('criticality', 20)->default('medium');
            $table->string('status', 30)->default('operational');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'asset_tag']);
        });

        Schema::create('cmms_work_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('wo_number', 40);
            $table->unsignedBigInteger('equipment_id')->nullable()->index();
            $table->string('title', 180);
            $table->string('wo_type', 30)->default('preventive');
            $table->string('priority', 20)->default('medium');
            $table->string('status', 30)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'wo_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmms_work_orders');
        Schema::dropIfExists('cmms_equipment');
    }
};
