<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cns_engagements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sow_code', 40);
            $table->string('client_name', 150);
            $table->string('title', 180);
            $table->string('practice_area', 80)->default('Strategy & Ops');
            $table->string('billing_model', 30)->default('fixed_fee'); // fixed_fee, time_and_materials, retainer, success_fee
            $table->string('partner_lead', 120);
            $table->decimal('contract_value', 18, 4)->default(0);
            $table->decimal('billed_amount', 18, 4)->default(0);
            $table->string('status', 30)->default('active'); // scoping, active, delivery_review, closed
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'sow_code']);
        });

        Schema::create('cns_consultants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('consultant_name', 120);
            $table->string('grade', 50)->default('Senior Consultant'); // Partner, Principal, Manager, Senior Consultant, Analyst
            $table->string('practice_area', 80)->default('Strategy & Ops');
            $table->decimal('hourly_bill_rate', 12, 4)->default(225);
            $table->decimal('weekly_capacity_hrs', 6, 2)->default(40);
            $table->decimal('allocated_hrs', 6, 2)->default(0);
            $table->string('status', 30)->default('on_bench'); // on_bench, assigned, overbooked
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('cns_milestones', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('engagement_id')->index();
            $table->string('deliverable_title', 180);
            $table->decimal('milestone_fee', 16, 4)->default(0);
            $table->date('due_date');
            $table->string('status', 30)->default('in_progress'); // in_progress, client_review, signed_off, billed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('cns_proposals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('proposal_code', 40);
            $table->string('client_name', 150);
            $table->string('title', 180);
            $table->string('practice_area', 80)->default('Digital Transformation');
            $table->decimal('estimated_fee', 16, 4)->default(0);
            $table->unsignedTinyInteger('win_probability_pct')->default(50);
            $table->string('status', 30)->default('submitted'); // drafting, submitted, shortlisted, won, lost
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'proposal_code']);
        });

        Schema::create('cns_disbursements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('engagement_id')->index();
            $table->string('consultant_name', 120);
            $table->string('category', 60)->default('Client Travel');
            $table->decimal('amount', 14, 4)->default(0);
            $table->string('status', 30)->default('logged'); // logged, approved, invoiced
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cns_disbursements');
        Schema::dropIfExists('cns_proposals');
        Schema::dropIfExists('cns_milestones');
        Schema::dropIfExists('cns_consultants');
        Schema::dropIfExists('cns_engagements');
    }
};
