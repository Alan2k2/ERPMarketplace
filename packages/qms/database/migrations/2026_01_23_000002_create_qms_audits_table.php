<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qms_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('audit_code', 40);
            $table->string('standard', 80)->default('ISO 9001:2015');
            $table->string('scope', 180);
            $table->string('auditor', 120);
            $table->unsignedTinyInteger('score')->default(0);
            $table->string('status', 30)->default('scheduled');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'audit_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qms_audits');
    }
};
