<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_approvals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('title', 200);
            $table->string('requested_by', 120);
            $table->decimal('amount', 16, 4)->default(0);
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->string('decided_by', 120)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug', 'status']);
        });

        Schema::create('package_goals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('metric_name', 160);
            $table->decimal('target_value', 16, 4)->default(100);
            $table->decimal('current_value', 16, 4)->default(0);
            $table->string('unit', 24)->default('%');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_goals');
        Schema::dropIfExists('package_approvals');
    }
};
