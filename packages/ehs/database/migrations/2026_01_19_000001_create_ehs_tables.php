<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ehs_incidents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('incident_code', 48);
            $table->string('title', 160);
            $table->string('severity', 24)->default('medium'); // low, medium, high, critical
            $table->string('status', 24)->default('open'); // open, closed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'ehs_inc_scope_idx');
        });

        Schema::create('ehs_emissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('scope_type', 24)->default('scope_2'); // scope_1, scope_2, scope_3
            $table->string('source', 140);
            $table->decimal('co2e_kg', 18, 4);
            $table->string('period', 32);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'ehs_em_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ehs_emissions');
        Schema::dropIfExists('ehs_incidents');
    }
};
