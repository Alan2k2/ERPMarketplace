<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_webhooks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name', 120);
            $table->string('target_url', 255);
            $table->string('event_type', 120);
            $table->string('signing_secret_preview', 24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id'], 'auto_wh_tenant_idx');
        });

        Schema::create('auto_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name', 140);
            $table->string('trigger_event', 120);
            $table->string('action_description', 200);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id'], 'auto_rl_tenant_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_rules');
        Schema::dropIfExists('auto_webhooks');
    }
};
