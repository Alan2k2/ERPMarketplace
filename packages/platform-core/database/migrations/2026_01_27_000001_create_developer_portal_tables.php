<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_developer')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_developer')->default(false)->after('is_super_admin');
            });
        }

        Schema::create('frontend_error_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('error_type', 60)->default('runtime_error');
            $table->string('message', 500);
            $table->text('stack_trace')->nullable();
            $table->string('page_url', 300)->nullable();
            $table->string('component', 120)->nullable();
            $table->string('browser_info', 255)->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key', 120)->unique();
            $table->string('category', 60)->default('architecture');
            $table->text('setting_value')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('frontend_error_logs');
        if (Schema::hasColumn('users', 'is_developer')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('is_developer');
            });
        }
    }
};
