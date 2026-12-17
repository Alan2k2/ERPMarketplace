<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plm_products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sku_code', 40);
            $table->string('name', 160);
            $table->string('stage', 30)->default('concept');
            $table->string('revision', 20)->default('Rev-A');
            $table->string('owner_name', 120)->default('R&D Team');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'sku_code']);
        });

        Schema::create('plm_ecos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('eco_number', 40);
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('title', 180);
            $table->string('reason', 220)->nullable();
            $table->string('status', 30)->default('review');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'eco_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plm_ecos');
        Schema::dropIfExists('plm_products');
    }
};
