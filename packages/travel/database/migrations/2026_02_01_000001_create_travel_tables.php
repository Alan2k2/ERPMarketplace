<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trv_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('trip_code', 40);
            $table->string('traveler_name', 120);
            $table->string('destination', 140);
            $table->string('purpose', 200);
            $table->decimal('estimated_budget', 14, 4)->default(0);
            $table->string('status', 30)->default('requested');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'trip_code']);
        });

        Schema::create('trv_per_diems', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('trip_id')->index();
            $table->string('category', 40)->default('flight');
            $table->decimal('amount', 14, 4)->default(0);
            $table->string('currency', 10)->default('USD');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'trip_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trv_per_diems');
        Schema::dropIfExists('trv_requests');
    }
};
