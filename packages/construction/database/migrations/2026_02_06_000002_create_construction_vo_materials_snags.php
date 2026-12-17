<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('con_variation_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('vo_number', 40);
            $table->unsignedBigInteger('site_id')->index();
            $table->string('title', 180);
            $table->string('reason', 220)->nullable();
            $table->decimal('cost_impact', 18, 4)->default(0);
            $table->integer('schedule_days_impact')->default(0);
            $table->string('status', 30)->default('proposed'); // proposed, approved, rejected
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'vo_number']);
        });

        Schema::create('con_material_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('req_number', 40);
            $table->unsignedBigInteger('site_id')->index();
            $table->string('material_name', 160);
            $table->decimal('qty', 14, 2)->default(1);
            $table->string('unit', 24)->default('MT');
            $table->string('status', 30)->default('requested'); // requested, dispatched, delivered
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'req_number']);
        });

        Schema::create('con_snags', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('snag_number', 40);
            $table->unsignedBigInteger('site_id')->index();
            $table->string('location_zone', 120);
            $table->string('defect_description', 220);
            $table->string('assigned_trade', 50)->default('civil');
            $table->string('severity', 20)->default('major');
            $table->string('status', 30)->default('open'); // open, rectified, verified
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'snag_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('con_snags');
        Schema::dropIfExists('con_material_requests');
        Schema::dropIfExists('con_variation_orders');
    }
};
