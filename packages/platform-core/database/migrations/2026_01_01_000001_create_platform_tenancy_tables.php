<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 150);
            $table->string('status', 32)->default('active')->index();
            $table->string('timezone', 64)->default('UTC');
            $table->string('currency', 3)->default('USD');
            $table->timestamps();
        });

        Schema::create('tenant_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 32)->default('active');
            $table->boolean('is_owner')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id'], 'tenant_users_tenant_user_unique');
            $table->index(['user_id', 'status'], 'tenant_users_user_status_idx');
        });

        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('currency', 3)->default('USD');
            $table->unsignedTinyInteger('fiscal_year_start_month')->default(1);
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique(['tenant_id', 'code'], 'companies_tenant_code_unique');
            $table->unique(['tenant_id', 'id'], 'companies_tenant_id_unique');
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'branches_scope_code_unique');
            $table->unique(['tenant_id', 'company_id', 'id'], 'branches_scope_id_unique');
            $table->foreign(['tenant_id', 'company_id'], 'branches_company_scope_fk')
                ->references(['tenant_id', 'id'])
                ->on('companies')
                ->cascadeOnDelete();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'departments_scope_code_unique');
            $table->foreign(['tenant_id', 'company_id'], 'departments_company_scope_fk')
                ->references(['tenant_id', 'id'])
                ->on('companies')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('tenant_users');
        Schema::dropIfExists('tenants');
    }
};
