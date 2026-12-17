<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hosp_folios', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('folio_code', 40);
            $table->unsignedBigInteger('reservation_id')->index();
            $table->string('category', 40)->default('restaurant');
            $table->string('description', 180);
            $table->decimal('amount', 14, 4)->default(0);
            $table->string('status', 24)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'folio_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosp_folios');
    }
};
