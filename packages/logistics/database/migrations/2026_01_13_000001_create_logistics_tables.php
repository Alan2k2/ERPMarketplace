<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('plate_number', 40);
            $table->string('model_name', 120);
            $table->string('driver_name', 120)->nullable();
            $table->string('status', 24)->default('available'); // available, on_trip, maintenance
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'log_veh_scope_idx');
        });

        Schema::create('log_shipments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('tracking_number', 48);
            $table->string('origin', 120);
            $table->string('destination', 120);
            $table->string('carrier_or_vehicle', 120)->nullable();
            $table->decimal('freight_cost', 18, 4)->default(0);
            $table->string('status', 24)->default('booked'); // booked, dispatched, delivered
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'log_shp_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_shipments');
        Schema::dropIfExists('log_vehicles');
    }
};
