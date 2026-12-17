<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leg_contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('contract_number', 48);
            $table->string('title', 160);
            $table->string('counterparty', 150);
            $table->decimal('value', 18, 4)->default(0);
            $table->date('renewal_date')->nullable();
            $table->string('status', 24)->default('active'); // draft, active, renewed, expired
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'leg_con_scope_idx');
        });

        Schema::create('leg_cases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('case_number', 48);
            $table->string('title', 160);
            $table->string('counsel', 120)->nullable();
            $table->string('status', 24)->default('open'); // open, in_review, closed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'leg_cas_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leg_cases');
        Schema::dropIfExists('leg_contracts');
    }
};
