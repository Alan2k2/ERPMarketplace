<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hosp_rooms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('room_number', 32);
            $table->string('room_type', 48)->default('deluxe');
            $table->string('floor', 24)->nullable();
            $table->decimal('nightly_rate', 14, 4)->default(0);
            $table->string('housekeeping_status', 24)->default('clean');
            $table->string('occupancy_status', 24)->default('available');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'room_number']);
        });

        Schema::create('hosp_reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('booking_code', 40);
            $table->unsignedBigInteger('room_id')->index();
            $table->string('guest_name', 140);
            $table->string('guest_phone', 40)->nullable();
            $table->date('check_in_date');
            $table->unsignedInteger('nights')->default(1);
            $table->decimal('total_amount', 14, 4)->default(0);
            $table->string('status', 24)->default('confirmed');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'booking_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosp_reservations');
        Schema::dropIfExists('hosp_rooms');
    }
};
