<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 32);
            $table->string('name', 150);
            $table->string('type', 32); // asset, liability, equity, revenue, expense
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'acc_accounts_scope_code_unique');
            $table->unique(['tenant_id', 'company_id', 'id'], 'acc_accounts_scope_id_unique');
            $table->index(['tenant_id', 'company_id', 'type'], 'acc_accounts_scope_type_idx');
        });

        Schema::create('acc_journals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('journal_number', 64);
            $table->date('entry_date');
            $table->string('reference', 120)->nullable();
            $table->string('description', 255);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('posted');
            $table->string('external_idempotency_key', 128)->nullable();
            $table->unsignedBigInteger('posted_by_user_id')->nullable();
            $table->timestamp('posted_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'journal_number'], 'acc_journals_scope_number_unique');
            $table->unique(['tenant_id', 'company_id', 'external_idempotency_key'], 'acc_journals_scope_idempotency_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'acc_journals_tenant_company_id_idx');
        });

        Schema::create('acc_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('journal_id');
            $table->unsignedBigInteger('account_id');
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'journal_id'], 'acc_lines_scope_journal_idx');
            $table->index(['tenant_id', 'company_id', 'account_id'], 'acc_lines_scope_account_idx');
            $table->foreign('journal_id', 'acc_lines_journal_fk')
                ->references('id')
                ->on('acc_journals')
                ->cascadeOnDelete();
            $table->foreign('account_id', 'acc_lines_account_fk')
                ->references('id')
                ->on('acc_accounts')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_lines');
        Schema::dropIfExists('acc_journals');
        Schema::dropIfExists('acc_accounts');
    }
};
