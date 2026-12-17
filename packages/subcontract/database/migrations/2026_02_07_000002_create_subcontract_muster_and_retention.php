<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_ra_bills', function (Blueprint $table): void {
            $table->boolean('retention_released')->default(false)->after('status');
        });

        Schema::create('sub_muster_rolls', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('subcontractor_id')->index();
            $table->string('site_name', 150);
            $table->date('work_date');
            $table->unsignedInteger('skilled_workers')->default(0);
            $table->unsignedInteger('unskilled_workers')->default(0);
            $table->decimal('daily_wage_total', 16, 4)->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'subcontractor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_muster_rolls');
        Schema::table('sub_ra_bills', function (Blueprint $table): void {
            $table->dropColumn('retention_released');
        });
    }
};
