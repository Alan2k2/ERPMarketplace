<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proc_rfqs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('rfq_number', 40);
            $table->string('title', 180);
            $table->unsignedBigInteger('supplier_id')->nullable()->index();
            $table->decimal('quoted_amount', 18, 4)->default(0);
            $table->string('status', 30)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'rfq_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proc_rfqs');
    }
};
