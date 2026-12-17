<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('name', 160);
            $table->string('sensor_type', 60)->default('TEMPERATURE');
            $table->string('operator', 10)->default('GT');
            $table->decimal('threshold_value', 14, 4);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'sensor_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_rules');
    }
};
