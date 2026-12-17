<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prj_projects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 48);
            $table->string('name', 160);
            $table->string('client_name', 150)->nullable();
            $table->decimal('budget', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('active'); // active, completed, on_hold
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'prj_projects_scope_code_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'prj_projects_scope_id_idx');
        });

        Schema::create('prj_timesheets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('project_id');
            $table->date('work_date');
            $table->decimal('hours', 6, 2);
            $table->decimal('hourly_rate', 18, 4)->default(0);
            $table->decimal('billable_amount', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('description', 255);
            $table->string('status', 24)->default('submitted'); // submitted, approved
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'project_id'], 'prj_timesheets_scope_prj_idx');
            $table->foreign('project_id', 'prj_timesheets_prj_fk')
                ->references('id')
                ->on('prj_projects')
                ->cascadeOnDelete();
        });

        Schema::create('prj_tickets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('ticket_number', 48);
            $table->string('subject', 180);
            $table->string('priority', 24)->default('medium'); // low, medium, high, critical
            $table->unsignedSmallInteger('sla_hours')->default(24);
            $table->string('status', 24)->default('open'); // open, in_progress, resolved
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'ticket_number'], 'prj_tickets_scope_num_unique');
            $table->index(['tenant_id', 'company_id', 'status'], 'prj_tickets_scope_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prj_tickets');
        Schema::dropIfExists('prj_timesheets');
        Schema::dropIfExists('prj_projects');
    }
};
