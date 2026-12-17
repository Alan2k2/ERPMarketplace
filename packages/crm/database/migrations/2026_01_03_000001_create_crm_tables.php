<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_contacts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('name', 150);
            $table->string('email', 180)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'id'], 'crm_contacts_scope_id_idx');
            $table->index(['tenant_id', 'company_id', 'email'], 'crm_contacts_scope_email_idx');
        });

        Schema::create('crm_leads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('title', 180);
            $table->string('source', 64)->default('direct');
            $table->string('status', 32)->default('new'); // new, contacted, qualified, disqualified
            $table->decimal('estimated_value', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'id'], 'crm_leads_scope_id_idx');
            $table->index(['tenant_id', 'company_id', 'status'], 'crm_leads_scope_status_idx');
            $table->foreign('contact_id', 'crm_leads_contact_fk')
                ->references('id')
                ->on('crm_contacts')
                ->nullOnDelete();
        });

        Schema::create('crm_deals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('title', 180);
            $table->string('stage', 32)->default('prospecting'); // prospecting, proposal, negotiation, won, lost
            $table->decimal('amount', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->date('expected_close_date')->nullable();
            $table->timestamp('won_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'id'], 'crm_deals_scope_id_idx');
            $table->index(['tenant_id', 'company_id', 'stage'], 'crm_deals_scope_stage_idx');
            $table->foreign('contact_id', 'crm_deals_contact_fk')
                ->references('id')
                ->on('crm_contacts')
                ->nullOnDelete();
            $table->foreign('lead_id', 'crm_deals_lead_fk')
                ->references('id')
                ->on('crm_leads')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_deals');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_contacts');
    }
};
