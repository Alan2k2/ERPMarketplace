<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('package_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('rule_name', 160);
            $table->string('trigger_event', 120);
            $table->string('condition_expr', 200)->nullable();
            $table->string('action_type', 40)->default('notify_bell');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('trigger_count')->default(0);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('package_comments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('author', 120);
            $table->string('tag', 32)->default('update');
            $table->text('message');
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('likes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('package_checklists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 64)->index();
            $table->string('title', 180);
            $table->string('category', 40)->default('daily_ops');
            $table->text('items_json');
            $table->unsignedInteger('completion_pct')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_checklists');
        Schema::dropIfExists('package_comments');
        Schema::dropIfExists('package_rules');
    }
};
