<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_acknowledgements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('article_id')->index();
            $table->string('user_name', 120);
            $table->timestamp('acknowledged_at');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'article_id']);
        });

        Schema::table('kb_posts', function (Blueprint $table): void {
            $table->boolean('is_pinned')->default(false)->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('kb_posts', function (Blueprint $table): void {
            $table->dropColumn('is_pinned');
        });
        Schema::dropIfExists('kb_acknowledgements');
    }
};
