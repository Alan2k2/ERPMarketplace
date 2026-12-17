<?php

declare(strict_types=1);

namespace Nubicus\ItStudio\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ItStudioController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $sprints = DB::table('it_sprints')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $bugs = DB::table('it_bugs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $releases = DB::table('it_releases')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $sec = DB::table('it_security_audits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('cvss_score')->orderByDesc('id')->get();
        $domains = DB::table('it_domains_ssl')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderBy('renewal_date')->get();
        $pipelines = DB::table('it_pipelines')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $cloud = DB::table('it_cloud_resources')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('monthly_cost')->get();
        $soc = DB::table('it_soc_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $slas = DB::table('it_slas')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();

        return response()->json([
            'sprints' => $sprints,
            'bugs' => $bugs,
            'releases' => $releases,
            'security_audits' => $sec,
            'domains_ssl' => $domains,
            'pipelines' => $pipelines,
            'cloud_resources' => $cloud,
            'soc_incidents' => $soc,
            'slas' => $slas,
            'kpis' => [
                'active_sprints' => $sprints->where('status', 'active')->count(),
                'open_bugs' => $bugs->where('status', '!=', 'closed')->count(),
                'critical_cves' => $sec->where('status', '!=', 'retested_closed')->whereIn('severity', ['critical', 'high'])->count(),
                'ssl_alerts' => $domains->whereIn('ssl_status', ['expiring_soon', 'expired'])->count(),
                'prod_releases' => $releases->where('status', 'deployed')->count(),
                'cloud_monthly_spend' => (float) $cloud->where('status', '!=', 'stopped')->sum('monthly_cost'),
                'active_soc_threats' => $soc->where('status', '!=', 'resolved')->count(),
                'sla_mrr' => (float) $slas->sum('monthly_fee'),
            ],
        ]);
    }

    public function storeSprint(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'project_name' => ['required', 'string', 'max:150'],
            'sprint_goal' => ['required', 'string', 'max:200'],
            'tech_stack' => ['nullable', 'string', 'max:100'],
            'committed_points' => ['required', 'integer', 'min:1'],
        ]);
        $count = DB::table('it_sprints')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('it_sprints')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'sprint_code' => sprintf('SPR-%03d', $count + 1),
            'project_name' => $v['project_name'],
            'sprint_goal' => $v['sprint_goal'],
            'tech_stack' => $v['tech_stack'] ?? 'React / Laravel / Flutter',
            'committed_points' => (int) $v['committed_points'],
            'completed_points' => 0,
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_sprints')->find($id)], 201);
    }

    public function updateSprint(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'add_points' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(['planned', 'active', 'completed'])],
        ]);
        $sp = DB::table('it_sprints')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $sp) {
            return response()->json(['message' => 'Sprint not found.'], 404);
        }
        $pts = min((int) $sp->committed_points, (int) $sp->completed_points + (int) ($v['add_points'] ?? 0));
        $status = $v['status'] ?? ($pts >= (int) $sp->committed_points ? 'completed' : $sp->status);
        DB::table('it_sprints')->where('id', $id)->update(['completed_points' => $pts, 'status' => $status, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('it_sprints')->find($id)]);
    }

    public function storeBug(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'project_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'platform' => ['sometimes', Rule::in(['web', 'ios', 'android', 'api', 'backend'])],
            'severity' => ['sometimes', Rule::in(['blocker', 'critical', 'major', 'minor'])],
            'assignee' => ['nullable', 'string', 'max:120'],
        ]);
        $count = DB::table('it_bugs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('it_bugs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'bug_code' => sprintf('BUG-%05d', $count + 1),
            'project_name' => $v['project_name'],
            'title' => $v['title'],
            'platform' => $v['platform'] ?? 'web',
            'severity' => $v['severity'] ?? 'major',
            'assignee' => $v['assignee'] ?? null,
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_bugs')->find($id)], 201);
    }

    public function updateBugStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'qa_verified', 'closed'])]]);
        DB::table('it_bugs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeRelease(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'project_name' => ['required', 'string', 'max:150'],
            'version_tag' => ['required', 'string', 'max:40'],
            'platform' => ['sometimes', Rule::in(['web', 'ios', 'android', 'api'])],
            'environment' => ['sometimes', Rule::in(['staging', 'production'])],
            'changelog' => ['required', 'string', 'max:240'],
        ]);
        $id = DB::table('it_releases')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'project_name' => $v['project_name'],
            'version_tag' => $v['version_tag'],
            'platform' => $v['platform'] ?? 'web',
            'environment' => $v['environment'] ?? 'staging',
            'changelog' => $v['changelog'],
            'status' => 'qa_review',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_releases')->find($id)], 201);
    }

    public function updateReleaseStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['building', 'qa_review', 'deployed', 'rolled_back'])]]);
        $upd = ['status' => $v['status'], 'updated_at' => now('UTC')];
        if ($v['status'] === 'deployed') {
            $upd['environment'] = 'production';
        }
        DB::table('it_releases')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->update($upd);

        return response()->json(['status' => $v['status']]);
    }

    public function storeSecurityFinding(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_or_asset' => ['required', 'string', 'max:160'],
            'vulnerability' => ['required', 'string', 'max:200'],
            'cve_or_owasp' => ['nullable', 'string', 'max:60'],
            'cvss_score' => ['required', 'numeric', 'min:0', 'max:10'],
        ]);
        $cvss = (float) $v['cvss_score'];
        $sev = $cvss >= 9.0 ? 'critical' : ($cvss >= 7.0 ? 'high' : ($cvss >= 4.0 ? 'medium' : 'low'));
        $count = DB::table('it_security_audits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('it_security_audits')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'finding_code' => sprintf('VAPT-%04d', $count + 1),
            'client_or_asset' => $v['client_or_asset'],
            'vulnerability' => $v['vulnerability'],
            'cve_or_owasp' => $v['cve_or_owasp'] ?? 'OWASP-A01',
            'cvss_score' => number_format($cvss, 1, '.', ''),
            'severity' => $sev,
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_security_audits')->find($id)], 201);
    }

    public function updateSecurityStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'patching', 'retested_closed'])]]);
        DB::table('it_security_audits')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeDomain(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'domain_name' => ['required', 'string', 'max:160'],
            'client_name' => ['required', 'string', 'max:150'],
            'hosting_provider' => ['nullable', 'string', 'max:100'],
            'ssl_status' => ['sometimes', Rule::in(['valid', 'expiring_soon', 'expired'])],
            'renewal_date' => ['nullable', 'date'],
        ]);
        $id = DB::table('it_domains_ssl')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'domain_name' => strtolower(trim($v['domain_name'])),
            'client_name' => $v['client_name'],
            'hosting_provider' => $v['hosting_provider'] ?? 'AWS / Cloudflare',
            'ssl_status' => $v['ssl_status'] ?? 'valid',
            'uptime_pct' => '99.98',
            'renewal_date' => $v['renewal_date'] ?? now('UTC')->addYear()->format('Y-m-d'),
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_domains_ssl')->find($id)], 201);
    }

    public function renewDomain(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('it_domains_ssl')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update([
                'ssl_status' => 'valid',
                'renewal_date' => now('UTC')->addYear()->format('Y-m-d'),
                'updated_at' => now('UTC'),
            ]);

        return response()->json(['data' => DB::table('it_domains_ssl')->find($id)]);
    }

    public function storePipeline(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'repo_name' => ['required', 'string', 'max:160'],
            'branch' => ['nullable', 'string', 'max:60'],
            'provider' => ['nullable', 'string', 'max:40'],
            'last_commit' => ['nullable', 'string', 'max:180'],
            'coverage_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ]);
        $id = DB::table('it_pipelines')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'repo_name' => $v['repo_name'],
            'branch' => $v['branch'] ?? 'main',
            'provider' => $v['provider'] ?? 'GitHub Actions',
            'last_commit' => $v['last_commit'] ?? 'feat: initial CI/CD workflow',
            'coverage_pct' => (int) ($v['coverage_pct'] ?? 88),
            'deploy_count' => 1,
            'build_status' => 'passing',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_pipelines')->find($id)], 201);
    }

    public function triggerPipeline(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $p = DB::table('it_pipelines')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $p) {
            return response()->json(['message' => 'Pipeline not found.'], 404);
        }
        DB::table('it_pipelines')->where('id', $id)->update([
            'deploy_count' => ((int) $p->deploy_count) + 1,
            'build_status' => 'passing',
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_pipelines')->find($id)]);
    }

    public function storeCloudResource(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'provider' => ['nullable', 'string', 'max:40'],
            'resource_type' => ['required', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:40'],
            'monthly_cost' => ['required', 'numeric', 'min:0'],
        ]);
        $id = DB::table('it_cloud_resources')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'provider' => $v['provider'] ?? 'AWS',
            'resource_type' => $v['resource_type'],
            'region' => $v['region'] ?? 'us-east-1',
            'monthly_cost' => number_format((float) $v['monthly_cost'], 4, '.', ''),
            'cpu_util_pct' => 45,
            'status' => 'healthy',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_cloud_resources')->find($id)], 201);
    }

    public function toggleCloudStatus(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $r = DB::table('it_cloud_resources')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $r) {
            return response()->json(['message' => 'Cloud resource not found.'], 404);
        }
        $next = $r->status === 'healthy' ? 'stopped' : 'healthy';
        DB::table('it_cloud_resources')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('it_cloud_resources')->find($id)]);
    }

    public function storeSocIncident(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_or_host' => ['required', 'string', 'max:160'],
            'threat_type' => ['required', 'string', 'max:80'],
            'severity' => ['sometimes', Rule::in(['critical', 'high', 'medium', 'low'])],
            'source_ip' => ['nullable', 'string', 'max:60'],
        ]);
        $count = DB::table('it_soc_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('it_soc_incidents')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'incident_code' => sprintf('SOC-%05d', $count + 1),
            'client_or_host' => $v['client_or_host'],
            'threat_type' => $v['threat_type'],
            'severity' => $v['severity'] ?? 'high',
            'source_ip' => $v['source_ip'] ?? null,
            'status' => 'investigating',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_soc_incidents')->find($id)], 201);
    }

    public function updateSocStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['investigating', 'contained', 'resolved'])]]);
        DB::table('it_soc_incidents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeSla(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'plan_name' => ['nullable', 'string', 'max:120'],
            'response_sla_mins' => ['sometimes', 'integer', 'min:1'],
            'uptime_target_pct' => ['sometimes', 'numeric', 'min:90', 'max:100'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
        ]);
        $id = DB::table('it_slas')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'client_name' => $v['client_name'],
            'plan_name' => $v['plan_name'] ?? '24x7 Managed DevOps & SOC',
            'response_sla_mins' => (int) ($v['response_sla_mins'] ?? 15),
            'uptime_target_pct' => number_format((float) ($v['uptime_target_pct'] ?? 99.95), 2, '.', ''),
            'monthly_fee' => number_format((float) $v['monthly_fee'], 4, '.', ''),
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('it_slas')->find($id)], 201);
    }
}
