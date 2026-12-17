<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_tasks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('title', 200);
            $table->string('priority', 20)->default('medium'); // low, medium, high
            $table->string('assigned_to', 120)->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('open'); // open, done
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug', 'status']);
        });

        Schema::create('package_notes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('app_slug', 60)->index();
            $table->string('author', 120);
            $table->text('body');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'app_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_notes');
        Schema::dropIfExists('package_tasks');
    }
};
