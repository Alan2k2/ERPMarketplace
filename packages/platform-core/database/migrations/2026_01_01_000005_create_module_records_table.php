<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('module_num', 8); // 001..150
            $table->string('reference_code', 48);
            $table->string('title', 180);
            $table->string('counterparty', 150)->nullable();
            $table->string('category', 80)->nullable();
            $table->decimal('amount', 18, 4)->default(0);
            $table->decimal('quantity', 18, 4)->default(1);
            $table->string('currency', 3)->default('USD');
            $table->date('target_date')->nullable();
            $table->string('priority', 24)->default('medium'); // low, medium, high, critical
            $table->string('status', 32)->default('draft'); // draft, submitted, approved, completed, cancelled
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'reference_code'], 'mod_rec_scope_ref_unique');
            $table->index(['tenant_id', 'company_id', 'module_num'], 'mod_rec_scope_mod_idx');
            $table->index(['tenant_id', 'company_id', 'module_num', 'status'], 'mod_rec_scope_mod_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_records');
    }
};
