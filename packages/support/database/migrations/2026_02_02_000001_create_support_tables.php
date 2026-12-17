<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cs_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('account_name', 150);
            $table->unsignedTinyInteger('health_score')->default(85);
            $table->string('tier', 30)->default('enterprise');
            $table->string('csm_owner', 120);
            $table->string('renewal_status', 30)->default('healthy');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'renewal_status']);
        });

        Schema::create('cs_warranties', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('claim_number', 40);
            $table->string('account_name', 150);
            $table->string('product_sku', 80);
            $table->string('issue_summary', 220);
            $table->string('status', 30)->default('submitted');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'claim_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cs_warranties');
        Schema::dropIfExists('cs_accounts');
    }
};
