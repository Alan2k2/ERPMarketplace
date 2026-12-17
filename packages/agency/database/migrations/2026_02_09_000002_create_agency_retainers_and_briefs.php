<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agy_retainers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('scope_tier', 40)->default('full_service');
            $table->decimal('monthly_fee', 16, 4)->default(0);
            $table->decimal('contracted_hours', 10, 2)->default(40);
            $table->decimal('hours_logged', 10, 2)->default(0);
            $table->string('account_lead', 120);
            $table->string('status', 30)->default('active'); // active, over_serviced, paused
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('agy_briefs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('brief_code', 40);
            $table->string('client_name', 150);
            $table->string('title', 180);
            $table->string('asset_type', 60)->default('Brand Identity');
            $table->string('designer', 120);
            $table->unsignedSmallInteger('revision_round')->default(1);
            $table->string('status', 30)->default('in_design'); // briefing, in_design, client_feedback, final_approved
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'brief_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agy_briefs');
        Schema::dropIfExists('agy_retainers');
    }
};
