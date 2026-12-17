<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erm_risks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('risk_code', 40);
            $table->string('title', 180);
            $table->string('category', 40)->default('operational');
            $table->unsignedTinyInteger('likelihood')->default(3);
            $table->unsignedTinyInteger('impact')->default(3);
            $table->unsignedTinyInteger('score')->default(9);
            $table->string('mitigation', 250)->nullable();
            $table->string('status', 30)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'risk_code']);
        });

        Schema::create('erm_controls', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('control_code', 40);
            $table->string('name', 160);
            $table->string('owner_name', 120);
            $table->string('effectiveness', 30)->default('effective');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'control_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erm_controls');
        Schema::dropIfExists('erm_risks');
    }
};
