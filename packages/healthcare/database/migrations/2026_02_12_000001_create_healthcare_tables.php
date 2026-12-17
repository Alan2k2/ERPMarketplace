<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hc_patients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('mrn_code', 40);
            $table->string('full_name', 150);
            $table->string('blood_group', 10)->default('O+');
            $table->string('phone', 40)->nullable();
            $table->string('insurance_provider', 120)->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'mrn_code']);
        });

        Schema::create('hc_appointments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('appt_code', 40);
            $table->unsignedBigInteger('patient_id')->index();
            $table->string('doctor_name', 120);
            $table->string('department', 80)->default('General Medicine');
            $table->date('scheduled_date');
            $table->string('status', 30)->default('scheduled'); // scheduled, checked_in, completed, cancelled
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'appt_code']);
        });

        Schema::create('hc_prescriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('rx_number', 40);
            $table->unsignedBigInteger('patient_id')->index();
            $table->string('doctor_name', 120);
            $table->string('medication', 180);
            $table->string('dosage', 100);
            $table->string('status', 30)->default('prescribed'); // prescribed, dispensed
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'rx_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hc_prescriptions');
        Schema::dropIfExists('hc_appointments');
        Schema::dropIfExists('hc_patients');
    }
};
