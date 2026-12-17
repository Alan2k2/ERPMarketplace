<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_sprints', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('sprint_code', 40);
            $table->string('project_name', 150);
            $table->string('sprint_goal', 200);
            $table->string('tech_stack', 100)->default('React / Laravel / Flutter');
            $table->unsignedInteger('committed_points')->default(40);
            $table->unsignedInteger('completed_points')->default(0);
            $table->string('status', 30)->default('active'); // planned, active, completed
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'sprint_code']);
        });

        Schema::create('it_bugs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('bug_code', 40);
            $table->string('project_name', 150);
            $table->string('title', 200);
            $table->string('platform', 30)->default('web'); // web, ios, android, api, backend
            $table->string('severity', 20)->default('major'); // blocker, critical, major, minor
            $table->string('assignee', 120)->nullable();
            $table->string('status', 30)->default('open'); // open, in_progress, qa_verified, closed
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'bug_code']);
        });

        Schema::create('it_releases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('project_name', 150);
            $table->string('version_tag', 40);
            $table->string('platform', 30)->default('web'); // web, ios, android, api
            $table->string('environment', 30)->default('staging'); // staging, production
            $table->string('changelog', 240);
            $table->string('status', 30)->default('qa_review'); // building, qa_review, deployed, rolled_back
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('it_security_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('finding_code', 40);
            $table->string('client_or_asset', 160);
            $table->string('vulnerability', 200);
            $table->string('cve_or_owasp', 60)->default('OWASP-A01');
            $table->decimal('cvss_score', 4, 1)->default(7.5);
            $table->string('severity', 20)->default('high'); // critical (>=9), high (>=7), medium (>=4), low
            $table->string('status', 30)->default('open'); // open, patching, retested_closed
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'finding_code']);
        });

        Schema::create('it_domains_ssl', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('domain_name', 160);
            $table->string('client_name', 150);
            $table->string('hosting_provider', 100)->default('AWS / Cloudflare');
            $table->string('ssl_status', 30)->default('valid'); // valid, expiring_soon, expired
            $table->decimal('uptime_pct', 5, 2)->default(99.98);
            $table->date('renewal_date');
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'ssl_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_domains_ssl');
        Schema::dropIfExists('it_security_audits');
        Schema::dropIfExists('it_releases');
        Schema::dropIfExists('it_bugs');
        Schema::dropIfExists('it_sprints');
    }
};
