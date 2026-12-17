<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fs_parts_usage', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('dispatch_id')->index();
            $table->string('part_sku', 80);
            $table->integer('qty')->default(1);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'dispatch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fs_parts_usage');
    }
};
