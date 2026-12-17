<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prt_estimates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('quote_number', 40);
            $table->string('customer_name', 150);
            $table->string('job_title', 180);
            $table->string('print_method', 30)->default('offset'); // offset, digital, flexo, wide_format, screen
            $table->unsignedInteger('quantity')->default(1000);
            $table->string('substrate_spec', 120)->default('300 GSM Art Card');
            $table->string('color_spec', 40)->default('4+4 CMYK');
            $table->string('finishing', 100)->default('Matte Lamination');
            $table->decimal('setup_plate_cost', 14, 4)->default(0);
            $table->decimal('unit_run_cost', 14, 4)->default(0);
            $table->decimal('margin_pct', 5, 2)->default(25.00);
            $table->decimal('quoted_price', 16, 4)->default(0);
            $table->string('status', 30)->default('quoted'); // quoted, converted, rejected
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'quote_number']);
        });

        Schema::create('prt_jobs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('job_number', 40);
            $table->string('customer_name', 150);
            $table->string('job_title', 180);
            $table->string('press_machine', 120)->default('Heidelberg Speedmaster 6C');
            $table->unsignedInteger('quantity')->default(1000);
            $table->unsignedInteger('waste_sheets')->default(0);
            $table->string('color_spec', 40)->default('4+4 CMYK');
            $table->string('finishing', 100)->default('None');
            $table->string('stage', 30)->default('prepress'); // prepress, plate_ready, printing, finishing, qc_passed, dispatched
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'job_number']);
        });

        Schema::create('prt_proofs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('job_id')->index();
            $table->string('artwork_version', 20)->default('v1.0');
            $table->string('color_profile', 40)->default('CMYK Coated FOGRA39');
            $table->boolean('bleed_verified')->default(true);
            $table->string('status', 30)->default('pending_proof'); // pending_proof, revision_requested, approved_for_press
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('prt_substrates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sku_code', 40);
            $table->string('name', 160);
            $table->string('category', 40)->default('paper'); // paper, ink, plate, vinyl, foil
            $table->unsignedInteger('gsm')->default(300);
            $table->decimal('stock_qty', 14, 2)->default(0);
            $table->decimal('reorder_level', 14, 2)->default(500);
            $table->string('unit', 24)->default('sheets');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'sku_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prt_substrates');
        Schema::dropIfExists('prt_proofs');
        Schema::dropIfExists('prt_jobs');
        Schema::dropIfExists('prt_estimates');
    }
};
