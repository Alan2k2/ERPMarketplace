<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qms_ncrs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('ncr_number', 48);
            $table->string('title', 160);
            $table->string('severity', 24)->default('major'); // minor, major, critical
            $table->string('capa_action', 220)->nullable();
            $table->string('status', 24)->default('open'); // open, capa_in_progress, closed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'qms_ncr_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qms_ncrs');
    }
};
