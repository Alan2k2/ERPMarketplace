<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('invoice_type', 16); // receivable (AR), payable (AP)
            $table->string('invoice_number', 64);
            $table->string('party_name', 160);
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('issued'); // issued, paid
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'invoice_number'], 'acc_inv_scope_number_unique');
            $table->index(['tenant_id', 'company_id', 'invoice_type', 'status'], 'acc_inv_scope_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_invoices');
    }
};
