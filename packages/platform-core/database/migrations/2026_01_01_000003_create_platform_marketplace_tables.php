<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->string('sku', 80)->unique();
            $table->text('description')->nullable();
            $table->string('entry_path', 120);
            $table->string('latest_version', 32);
            $table->json('manifest_json');
            $table->timestamps();
        });

        Schema::create('app_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('version', 32);
            $table->json('manifest_json');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['application_id', 'version'], 'app_versions_app_ver_unique');
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('plan_code', 64);
            $table->string('status', 32)->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status'], 'subscriptions_tenant_status_idx');
        });

        Schema::create('entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('app_slug', 64);
            $table->string('status', 32)->default('active');
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'app_slug'], 'entitlements_tenant_app_unique');
        });

        Schema::create('tenant_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('app_slug', 64);
            $table->string('installed_version', 32)->nullable();
            $table->string('status', 32)->default('pending');
            $table->json('provisioning_state_json')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'app_slug'], 'tenant_apps_tenant_app_unique');
            $table->index(['tenant_id', 'status'], 'tenant_apps_tenant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_applications');
        Schema::dropIfExists('entitlements');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('app_versions');
        Schema::dropIfExists('applications');
    }
};
