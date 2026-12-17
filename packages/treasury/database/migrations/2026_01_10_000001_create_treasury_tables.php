<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tr_bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('bank_name', 120);
            $table->string('account_label', 120);
            $table->string('currency', 3)->default('USD');
            $table->decimal('balance', 18, 4)->default(0);
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'tr_bank_scope_idx');
        });

        Schema::create('tr_expense_claims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('claim_number', 48);
            $table->string('employee_name', 120);
            $table->string('category', 80);
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('submitted'); // submitted, approved, reimbursed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'tr_exp_scope_idx');
        });

        Schema::create('tr_budgets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('department', 100);
            $table->string('fiscal_period', 32);
            $table->decimal('allocated_amount', 18, 4);
            $table->decimal('spent_amount', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'tr_bud_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tr_budgets');
        Schema::dropIfExists('tr_expense_claims');
        Schema::dropIfExists('tr_bank_accounts');
    }
};
