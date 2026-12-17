<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vertical_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('bundle_slug', 64);
            $table->string('record_type', 64);
            $table->string('reference_code', 48);
            $table->string('title', 180);
            $table->string('party_name', 150)->nullable();
            $table->decimal('amount', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 32);
            $table->json('attributes_json')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'reference_code'], 'vert_rec_scope_ref_unique');
            $table->index(['tenant_id', 'company_id', 'bundle_slug'], 'vert_rec_scope_bundle_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vertical_records');
    }
};
