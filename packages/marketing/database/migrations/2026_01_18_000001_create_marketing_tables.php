<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkt_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('name', 150);
            $table->string('channel', 40)->default('email'); // email, sms, social, events
            $table->decimal('budget', 18, 4)->default(0);
            $table->unsignedInteger('leads_generated')->default(0);
            $table->string('status', 24)->default('active'); // draft, active, completed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'mkt_cmp_scope_idx');
        });

        Schema::create('mkt_surveys', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('customer_name', 140);
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->string('comment', 300)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'mkt_srv_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_surveys');
        Schema::dropIfExists('mkt_campaigns');
    }
};
