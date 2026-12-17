<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_pipelines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('repo_name', 160);
            $table->string('branch', 60)->default('main');
            $table->string('provider', 40)->default('GitHub Actions');
            $table->string('last_commit', 180)->default('Initial release pipeline');
            $table->unsignedTinyInteger('coverage_pct')->default(86);
            $table->unsignedInteger('deploy_count')->default(1);
            $table->string('build_status', 30)->default('passing'); // passing, failing, running
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'build_status']);
        });

        Schema::create('it_cloud_resources', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('provider', 40)->default('AWS');
            $table->string('resource_type', 80)->default('EKS Kubernetes Cluster');
            $table->string('region', 40)->default('us-east-1');
            $table->decimal('monthly_cost', 14, 4)->default(0);
            $table->unsignedTinyInteger('cpu_util_pct')->default(42);
            $table->string('status', 30)->default('healthy'); // healthy, degraded, stopped
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('it_soc_incidents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('incident_code', 40);
            $table->string('client_or_host', 160);
            $table->string('threat_type', 80)->default('Brute Force');
            $table->string('severity', 20)->default('high');
            $table->string('source_ip', 60)->nullable();
            $table->string('status', 30)->default('investigating'); // investigating, contained, resolved
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'incident_code']);
        });

        Schema::create('it_slas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('client_name', 150);
            $table->string('plan_name', 120)->default('24x7 Managed DevOps & SOC');
            $table->unsignedInteger('response_sla_mins')->default(15);
            $table->decimal('uptime_target_pct', 5, 2)->default(99.95);
            $table->decimal('monthly_fee', 14, 4)->default(0);
            $table->string('status', 30)->default('active'); // active, breached, renewed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_slas');
        Schema::dropIfExists('it_soc_incidents');
        Schema::dropIfExists('it_cloud_resources');
        Schema::dropIfExists('it_pipelines');
    }
};
