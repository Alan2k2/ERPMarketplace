<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rec_vacancies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('title', 150);
            $table->string('department', 100);
            $table->unsignedInteger('openings')->default(1);
            $table->string('status', 24)->default('open');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'rec_vac_scope_idx');
        });

        Schema::create('rec_applicants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('candidate_name', 150);
            $table->string('email', 160)->nullable();
            $table->string('role_applied', 150);
            $table->string('stage', 32)->default('applied'); // applied, interview, offer, hired
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'rec_app_scope_idx');
        });

        Schema::create('rec_courses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('title', 160);
            $table->string('category', 80);
            $table->unsignedInteger('duration_hours')->default(2);
            $table->unsignedInteger('enrolled_count')->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'rec_crs_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rec_courses');
        Schema::dropIfExists('rec_applicants');
        Schema::dropIfExists('rec_vacancies');
    }
};
