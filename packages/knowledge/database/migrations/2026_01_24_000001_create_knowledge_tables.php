<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_articles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('title');
            $table->string('category', 80)->default('SOP');
            $table->string('version', 20)->default('v1.0');
            $table->text('body');
            $table->string('status', 30)->default('DRAFT');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('kb_posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('title');
            $table->string('author', 120);
            $table->text('message');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_posts');
        Schema::dropIfExists('kb_articles');
    }
};
