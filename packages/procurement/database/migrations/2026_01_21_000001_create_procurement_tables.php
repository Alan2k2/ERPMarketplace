<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proc_suppliers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('vendor_code', 40);
            $table->string('name', 150);
            $table->string('category', 80)->default('General');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->string('status', 24)->default('qualified');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'proc_sup_scope_idx');
        });

        Schema::create('proc_requisitions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('req_number', 48);
            $table->string('department', 100);
            $table->string('item_description', 180);
            $table->decimal('estimated_cost', 18, 4)->default(0);
            $table->string('status', 24)->default('submitted'); // submitted, approved, rejected
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'proc_req_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proc_requisitions');
        Schema::dropIfExists('proc_suppliers');
    }
};
