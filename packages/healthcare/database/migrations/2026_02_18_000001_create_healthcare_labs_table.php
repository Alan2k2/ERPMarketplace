<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hc_lab_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('lab_code', 40);
            $table->unsignedBigInteger('patient_id')->index();
            $table->string('test_name', 160);
            $table->string('specimen', 80)->default('Blood');
            $table->string('result_summary', 240)->nullable();
            $table->string('status', 24)->default('ordered');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'lab_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hc_lab_orders');
    }
};
