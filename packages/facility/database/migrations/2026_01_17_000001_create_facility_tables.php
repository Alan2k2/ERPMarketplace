<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fac_visitors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('pass_code', 32);
            $table->string('visitor_name', 140);
            $table->string('host_name', 140)->nullable();
            $table->string('purpose', 160)->nullable();
            $table->string('status', 24)->default('checked_in'); // checked_in, checked_out
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'fac_vis_scope_idx');
        });

        Schema::create('fac_bookings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('space_name', 120);
            $table->string('booked_by', 120);
            $table->date('booking_date');
            $table->string('slot', 40)->default('09:00-11:00');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'fac_bk_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fac_bookings');
        Schema::dropIfExists('fac_visitors');
    }
};
