<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_devices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('device_code', 60);
            $table->string('name');
            $table->string('sensor_type', 60)->default('TEMPERATURE');
            $table->string('status', 30)->default('ONLINE');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'device_code']);
        });

        Schema::create('iot_readings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('device_id')->index();
            $table->string('metric_name', 80);
            $table->decimal('reading_value', 14, 4);
            $table->string('unit', 24)->default('°C');
            $table->boolean('is_alert')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'is_alert']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_readings');
        Schema::dropIfExists('iot_devices');
    }
};
