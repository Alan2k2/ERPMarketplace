<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mfg_boms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('bom_code', 48);
            $table->string('product_name', 160);
            $table->string('revision', 16)->default('R1');
            $table->decimal('standard_cost', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->json('components_json')->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'bom_code'], 'mfg_boms_scope_code_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'mfg_boms_scope_id_idx');
        });

        Schema::create('mfg_work_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('bom_id');
            $table->string('wo_number', 48);
            $table->decimal('planned_qty', 18, 4);
            $table->decimal('produced_qty', 18, 4)->default(0);
            $table->decimal('scrap_qty', 18, 4)->default(0);
            $table->string('status', 24)->default('planned'); // planned, in_progress, completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'wo_number'], 'mfg_wo_scope_number_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'mfg_wo_scope_id_idx');
            $table->foreign('bom_id', 'mfg_wo_bom_fk')
                ->references('id')
                ->on('mfg_boms')
                ->restrictOnDelete();
        });

        Schema::create('mfg_qc_inspections', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('work_order_id');
            $table->string('result', 24); // passed, failed, rework
            $table->unsignedInteger('defects_found')->default(0);
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('inspector_user_id')->nullable();
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'work_order_id'], 'mfg_qc_scope_wo_idx');
            $table->foreign('work_order_id', 'mfg_qc_wo_fk')
                ->references('id')
                ->on('mfg_work_orders')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfg_qc_inspections');
        Schema::dropIfExists('mfg_work_orders');
        Schema::dropIfExists('mfg_boms');
    }
};
