<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ast_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('asset_tag', 48);
            $table->string('name', 160);
            $table->string('category', 80)->default('equipment'); // equipment, it, facility, vehicle
            $table->decimal('acquisition_cost', 18, 4);
            $table->decimal('accumulated_depreciation', 18, 4)->default(0);
            $table->decimal('annual_depreciation_rate', 5, 2)->default(20.00);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('active'); // requested, active, maintenance, retired
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'asset_tag'], 'ast_assets_scope_tag_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'ast_assets_scope_id_idx');
        });

        Schema::create('ast_compliance_obligations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('title', 180);
            $table->string('framework', 80)->default('ISO27001');
            $table->date('due_date')->nullable();
            $table->string('risk_level', 24)->default('medium'); // low, medium, high
            $table->string('status', 24)->default('open'); // open, compliant, overdue
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'status'], 'ast_comp_scope_status_idx');
        });

        Schema::create('wf_approval_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('domain', 64); // accounting, hrms, procurement, assets
            $table->string('name', 140);
            $table->decimal('threshold_amount', 18, 4)->default(0);
            $table->string('approver_role_slug', 80)->default('tenant_owner');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'domain'], 'wf_rules_scope_domain_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wf_approval_rules');
        Schema::dropIfExists('ast_compliance_obligations');
        Schema::dropIfExists('ast_assets');
    }
};
