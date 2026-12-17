<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itsm_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('change_number', 48);
            $table->string('title', 160);
            $table->string('risk_level', 24)->default('medium'); // low, medium, high
            $table->string('status', 24)->default('requested'); // requested, approved, deployed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'itsm_chg_scope_idx');
        });

        Schema::create('itsm_cmdb_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('ci_name', 150);
            $table->string('ci_type', 60)->default('software_license'); // server, laptop, software_license, cloud
            $table->unsignedInteger('seats_or_units')->default(1);
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'itsm_ci_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itsm_cmdb_items');
        Schema::dropIfExists('itsm_changes');
    }
};
