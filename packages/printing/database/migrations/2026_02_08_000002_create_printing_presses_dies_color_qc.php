<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prt_presses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('press_code', 40);
            $table->string('name', 150);
            $table->string('technology', 30)->default('offset'); // offset, digital, flexo, wide_format, finishing
            $table->unsignedInteger('max_sph')->default(15000);
            $table->unsignedBigInteger('impressions_counter')->default(0);
            $table->string('status', 30)->default('idle'); // running, idle, maintenance
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'press_code']);
        });

        Schema::create('prt_dies_plates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('tool_code', 40);
            $table->string('name', 160);
            $table->string('tool_type', 30)->default('die_cut'); // die_cut, ctp_plate, flexo_cylinder, emboss_block
            $table->string('customer_name', 150)->nullable();
            $table->string('shelf_location', 80)->default('Rack A-01');
            $table->unsignedInteger('usage_count')->default(0);
            $table->string('status', 30)->default('available'); // available, on_press, worn
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'tool_code']);
        });

        Schema::create('prt_color_checks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('job_id')->index();
            $table->string('target_pantone', 80);
            $table->decimal('delta_e_value', 6, 2)->default(0);
            $table->string('inspector_name', 120);
            $table->string('result', 20)->default('pass'); // pass (<=2.0), fail (>2.0)
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'job_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prt_color_checks');
        Schema::dropIfExists('prt_dies_plates');
        Schema::dropIfExists('prt_presses');
    }
};
