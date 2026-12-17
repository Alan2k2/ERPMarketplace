import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function ItStudioApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'sprints' | 'bugs' | 'releases' | 'security' | 'domains' | 'pipelines' | 'cloud' | 'soc' | 'slas'>('sprints');

  // Sprint form
  const [spProj, setSpProj] = useState('');
  const [spGoal, setSpGoal] = useState('');
  const [spStack, setSpStack] = useState('React / Laravel / Flutter');
  const [spPts, setSpPts] = useState('40');

  // Bug form
  const [bgProj, setBgProj] = useState('');
  const [bgTitle, setBgTitle] = useState('');
  const [bgPlat, setBgPlat] = useState<'web' | 'ios' | 'android' | 'api' | 'backend'>('web');
  const [bgSev, setBgSev] = useState<'blocker' | 'critical' | 'major' | 'minor'>('critical');
  const [bgAss, setBgAss] = useState('');

  // Release form
  const [relProj, setRelProj] = useState('');
  const [relVer, setRelVer] = useState('v1.0.0');
  const [relPlat, setRelPlat] = useState<'web' | 'ios' | 'android' | 'api'>('web');
  const [relLog, setRelLog] = useState('');

  // Security VAPT form
  const [secAsset, setSecAsset] = useState('');
  const [secVuln, setSecVuln] = useState('');
  const [secCve, setSecCve] = useState('OWASP-A01');
  const [secCvss, setSecCvss] = useState('8.5');

  // Domain / SSL form
  const [domName, setDomName] = useState('');
  const [domClient, setDomClient] = useState('');
  const [domHost, setDomHost] = useState('AWS / Cloudflare');
  const [domSsl, setDomSsl] = useState<'valid' | 'expiring_soon' | 'expired'>('valid');

  // CI/CD Pipeline form
  const [repoName, setRepoName] = useState('');
  const [repoBranch, setRepoBranch] = useState('main');
  const [repoProv, setRepoProv] = useState('GitHub Actions');
  const [repoCov, setRepoCov] = useState('88');

  // Cloud FinOps form
  const [cldClient, setCldClient] = useState('');
  const [cldProv, setCldProv] = useState('AWS');
  const [cldType, setCldType] = useState('EKS Kubernetes Cluster');
  const [cldReg, setCldReg] = useState('us-east-1');
  const [cldCost, setCldCost] = useState('1250');

  // SOC Incident form
  const [socHost, setSocHost] = useState('');
  const [socThreat, setSocThreat] = useState('Brute Force');
  const [socSev, setSocSev] = useState<'critical' | 'high' | 'medium' | 'low'>('high');
  const [socIp, setSocIp] = useState('');

  // Managed SLA form
  const [slaClient, setSlaClient] = useState('');
  const [slaPlan, setSlaPlan] = useState('24x7 Managed DevOps & SOC');
  const [slaMins, setSlaMins] = useState('15');
  const [slaFee, setSlaFee] = useState('4500');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'itstudio'],
    queryFn: () =>
      apiRequest<{
        sprints: Array<{ id: number; sprint_code: string; project_name: string; sprint_goal: string; tech_stack: string; committed_points: number; completed_points: number; status: string }>;
        bugs: Array<{ id: number; bug_code: string; project_name: string; title: string; platform: string; severity: string; assignee: string | null; status: string }>;
        releases: Array<{ id: number; project_name: string; version_tag: string; platform: string; environment: string; changelog: string; status: string }>;
        security_audits: Array<{ id: number; finding_code: string; client_or_asset: string; vulnerability: string; cve_or_owasp: string; cvss_score: string; severity: string; status: string }>;
        domains_ssl: Array<{ id: number; domain_name: string; client_name: string; hosting_provider: string; ssl_status: string; uptime_pct: string; renewal_date: string }>;
        pipelines: Array<{ id: number; repo_name: string; branch: string; provider: string; last_commit: string; coverage_pct: number; deploy_count: number; build_status: string }>;
        cloud_resources: Array<{ id: number; client_name: string; provider: string; resource_type: string; region: string; monthly_cost: string; cpu_util_pct: number; status: string }>;
        soc_incidents: Array<{ id: number; incident_code: string; client_or_host: string; threat_type: string; severity: string; source_ip: string | null; status: string }>;
        slas: Array<{ id: number; client_name: string; plan_name: string; response_sla_mins: number; uptime_target_pct: string; monthly_fee: string; status: string }>;
        kpis: { active_sprints: number; open_bugs: number; critical_cves: number; ssl_alerts: number; prod_releases: number; cloud_monthly_spend: number; active_soc_threats: number; sla_mrr: number };
      }>('/api/v1/itstudio/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'itstudio'] });

  const addSprint = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/sprints', { method: 'POST', context: ctx, body: { project_name: spProj, sprint_goal: spGoal, tech_stack: spStack, committed_points: Number(spPts) } }),
    onSuccess: () => { setSpGoal(''); inv(); },
  });

  const bumpSprint = useMutation({
    mutationFn: ({ id, add_points }: { id: number; add_points: number }) => apiRequest(`/api/v1/itstudio/sprints/${id}/update`, { method: 'POST', context: ctx, body: { add_points } }),
    onSuccess: inv,
  });

  const addBug = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/bugs', { method: 'POST', context: ctx, body: { project_name: bgProj, title: bgTitle, platform: bgPlat, severity: bgSev, assignee: bgAss || null } }),
    onSuccess: () => { setBgTitle(''); inv(); },
  });

  const moveBug = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/itstudio/bugs/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addRel = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/releases', { method: 'POST', context: ctx, body: { project_name: relProj, version_tag: relVer, platform: relPlat, changelog: relLog } }),
    onSuccess: () => { setRelLog(''); inv(); },
  });

  const moveRel = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/itstudio/releases/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addSec = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/security', { method: 'POST', context: ctx, body: { client_or_asset: secAsset, vulnerability: secVuln, cve_or_owasp: secCve, cvss_score: Number(secCvss) } }),
    onSuccess: () => { setSecVuln(''); inv(); },
  });

  const moveSec = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/itstudio/security/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addDom = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/domains', { method: 'POST', context: ctx, body: { domain_name: domName, client_name: domClient, hosting_provider: domHost, ssl_status: domSsl } }),
    onSuccess: () => { setDomName(''); setDomClient(''); inv(); },
  });

  const renewDom = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/itstudio/domains/${id}/renew`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addPipe = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/pipelines', { method: 'POST', context: ctx, body: { repo_name: repoName, branch: repoBranch, provider: repoProv, coverage_pct: Number(repoCov) } }),
    onSuccess: () => { setRepoName(''); inv(); },
  });

  const triggerPipe = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/itstudio/pipelines/${id}/trigger`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addCloud = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/cloud', { method: 'POST', context: ctx, body: { client_name: cldClient, provider: cldProv, resource_type: cldType, region: cldReg, monthly_cost: Number(cldCost) } }),
    onSuccess: () => { setCldClient(''); inv(); },
  });

  const toggleCloud = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/itstudio/cloud/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addSoc = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/soc', { method: 'POST', context: ctx, body: { client_or_host: socHost, threat_type: socThreat, severity: socSev, source_ip: socIp || null } }),
    onSuccess: () => { setSocHost(''); setSocIp(''); inv(); },
  });

  const moveSoc = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'contained' | 'resolved' }) => apiRequest(`/api/v1/itstudio/soc/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addSla = useMutation({
    mutationFn: () => apiRequest('/api/v1/itstudio/slas', { method: 'POST', context: ctx, body: { client_name: slaClient, plan_name: slaPlan, response_sla_mins: Number(slaMins), monthly_fee: Number(slaFee) } }),
    onSuccess: () => { setSlaClient(''); inv(); },
  });

  const sprints = q.data?.sprints ?? [];
  const bugs = q.data?.bugs ?? [];
  const releases = q.data?.releases ?? [];
  const sec = q.data?.security_audits ?? [];
  const domains = q.data?.domains_ssl ?? [];
  const pipelines = q.data?.pipelines ?? [];
  const cloud = q.data?.cloud_resources ?? [];
  const soc = q.data?.soc_incidents ?? [];
  const slas = q.data?.slas ?? [];
  const k = q.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">IT Engineering, Mobile/Web Dev & Cybersecurity (VAPT)</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Agile sprints, QA bug tracker, iOS/Android/Web release pipelines, cybersecurity VAPT/CVE remediation, and client domains/SSL (pair with Digital Agency for SEO & SMO).
          </p>
        </div>
        <button
          className="btn btn-outline"
          onClick={() => exportToCsv(`itstudio-${tab}.csv`, tab === 'sprints' ? sprints : tab === 'bugs' ? bugs : tab === 'releases' ? releases : tab === 'security' ? sec : domains)}
        >
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Agile Sprints</div><div className="kpi-value">{k?.active_sprints ?? 0}</div><div className="kpi-sub">Prod Releases: {k?.prod_releases ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Open QA Bugs</div><div className="kpi-value">{k?.open_bugs ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Critical/High VAPT CVEs</div><div className="kpi-value">{k?.critical_cves ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Expiring SSL / Domains</div><div className="kpi-value">{k?.ssl_alerts ?? 0}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'sprints' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('sprints')}>Agile Sprints ({sprints.length})</button>
        <button className={`btn ${tab === 'bugs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('bugs')}>QA Bug Tracker ({bugs.length})</button>
        <button className={`btn ${tab === 'releases' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('releases')}>App & Web Releases ({releases.length})</button>
        <button className={`btn ${tab === 'security' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('security')}>Cybersecurity VAPT ({sec.length})</button>
        <button className={`btn ${tab === 'domains' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('domains')}>Domains & SSL ({domains.length})</button>
        <button className={`btn ${tab === 'pipelines' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('pipelines')}>CI/CD Pipelines ({pipelines.length})</button>
        <button className={`btn ${tab === 'cloud' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('cloud')}>Cloud FinOps ({cloud.length})</button>
        <button className={`btn ${tab === 'soc' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('soc')}>SOC Incidents ({soc.length})</button>
        <button className={`btn ${tab === 'slas' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('slas')}>Managed SLAs ({slas.length})</button>
      </div>

      {tab === 'sprints' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Agile Sprints & Story-Point Velocity</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSprint.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Software / App Project" value={spProj} onChange={(e) => setSpProj(e.target.value)} required />
            <input className="input" placeholder="Sprint Goal" value={spGoal} onChange={(e) => setSpGoal(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Tech Stack" value={spStack} onChange={(e) => setSpStack(e.target.value)} />
              <input className="input" style={{ width: 85 }} type="number" placeholder="Pts" value={spPts} onChange={(e) => setSpPts(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Start</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Sprint</th><th>Project & Goal</th><th>Stack</th><th>Velocity</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {sprints.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.sprint_code}</code></td>
                  <td><strong>{s.project_name}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{s.sprint_goal}</div></td>
                  <td>{s.tech_stack}</td>
                  <td><strong>{s.completed_points} / {s.committed_points} pts</strong> ({Math.round((s.completed_points / Math.max(1, s.committed_points)) * 100)}%)</td>
                  <td><span className={`badge ${s.status === 'completed' ? 'badge-active' : 'badge-warn'}`}>{s.status}</span></td>
                  <td>{s.status !== 'completed' && <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => bumpSprint.mutate({ id: s.id, add_points: 10 })}>+10 pts</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'bugs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>QA Defect & Bug Tracker (Web / iOS / Android / API)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addBug.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Project Name" value={bgProj} onChange={(e) => setBgProj(e.target.value)} required />
            <input className="input" placeholder="Bug Summary" value={bgTitle} onChange={(e) => setBgTitle(e.target.value)} required />
            <select className="select" value={bgPlat} onChange={(e) => setBgPlat(e.target.value as 'web' | 'ios' | 'android' | 'api' | 'backend')}>
              <option value="web">Web App</option><option value="ios">iOS App</option><option value="android">Android App</option><option value="api">REST / GraphQL API</option><option value="backend">Backend</option>
            </select>
            <select className="select" value={bgSev} onChange={(e) => setBgSev(e.target.value as 'blocker' | 'critical' | 'major' | 'minor')}>
              <option value="blocker">Blocker</option><option value="critical">Critical</option><option value="major">Major</option><option value="minor">Minor</option>
            </select>
            <input className="input" placeholder="Assigned Engineer" value={bgAss} onChange={(e) => setBgAss(e.target.value)} />
            <button className="btn btn-teal" type="submit">Log Bug</button>
          </form>
          <table className="table">
            <thead><tr><th>Bug #</th><th>Project & Issue</th><th>Platform</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {bugs.map((b) => {
                const next = b.status === 'open' ? 'in_progress' : b.status === 'in_progress' ? 'qa_verified' : 'closed';
                return (
                  <tr key={b.id}>
                    <td><code>{b.bug_code}</code></td>
                    <td><strong>{b.title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{b.project_name}{b.assignee ? ` • ${b.assignee}` : ''}</div></td>
                    <td><code>{b.platform}</code></td>
                    <td><span className={`badge ${b.severity === 'blocker' || b.severity === 'critical' ? 'badge-danger' : 'badge-warn'}`}>{b.severity}</span></td>
                    <td><span className={`badge ${b.status === 'closed' ? 'badge-active' : 'badge-warn'}`}>{b.status}</span></td>
                    <td>{b.status !== 'closed' && <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveBug.mutate({ id: b.id, status: next })}>→ {next}</button>}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'releases' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Mobile App Store, Play Store & Web Release Pipeline</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRel.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="App / Web Project" value={relProj} onChange={(e) => setRelProj(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Version (v2.5.0)" value={relVer} onChange={(e) => setRelVer(e.target.value)} required />
              <select className="select" value={relPlat} onChange={(e) => setRelPlat(e.target.value as 'web' | 'ios' | 'android' | 'api')}>
                <option value="web">Web</option><option value="ios">iOS</option><option value="android">Android</option><option value="api">API</option>
              </select>
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Release Changelog" value={relLog} onChange={(e) => setRelLog(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Stage</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Project</th><th>Version</th><th>Env</th><th>Changelog</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {releases.map((r) => (
                <tr key={r.id}>
                  <td><strong>{r.project_name}</strong> ({r.platform})</td><td><code>{r.version_tag}</code></td>
                  <td><span className="badge badge-muted">{r.environment}</span></td><td>{r.changelog}</td>
                  <td><span className={`badge ${r.status === 'deployed' ? 'badge-active' : r.status === 'rolled_back' ? 'badge-danger' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>
                    {r.status !== 'deployed' ? (
                      <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveRel.mutate({ id: r.id, status: 'deployed' })}>Deploy Prod</button>
                    ) : (
                      <button className="btn btn-danger" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveRel.mutate({ id: r.id, status: 'rolled_back' })}>Rollback</button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'security' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Cybersecurity VAPT Findings, OWASP & CVE Remediation</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSec.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client / Target Asset (e.g. api.client.com)" value={secAsset} onChange={(e) => setSecAsset(e.target.value)} required />
            <input className="input" placeholder="Vulnerability Finding" value={secVuln} onChange={(e) => setSecVuln(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="CVE / OWASP" value={secCve} onChange={(e) => setSecCve(e.target.value)} />
              <input className="input" style={{ width: 85 }} type="number" step="0.1" min="0" max="10" placeholder="CVSS" value={secCvss} onChange={(e) => setSecCvss(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Log VAPT</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Target Asset & Finding</th><th>CVSS</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {sec.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.finding_code}</code></td>
                  <td><strong>{s.vulnerability}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{s.client_or_asset} • {s.cve_or_owasp}</div></td>
                  <td><code>{s.cvss_score}</code></td>
                  <td><span className={`badge ${s.severity === 'critical' || s.severity === 'high' ? 'badge-danger' : 'badge-warn'}`}>{s.severity}</span></td>
                  <td><span className={`badge ${s.status === 'retested_closed' ? 'badge-active' : 'badge-warn'}`}>{s.status}</span></td>
                  <td>
                    {s.status !== 'retested_closed' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveSec.mutate({ id: s.id, status: s.status === 'open' ? 'patching' : 'retested_closed' })}>
                        {s.status === 'open' ? 'Start Patch' : 'Retest & Close'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'domains' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Client Domains, Cloud Hosting & SSL Certificate Monitor</h3>
          <form onSubmit={(e) => { e.preventDefault(); addDom.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Domain (e.g. app.client.io)" value={domName} onChange={(e) => setDomName(e.target.value)} required />
            <input className="input" placeholder="Client Name" value={domClient} onChange={(e) => setDomClient(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Cloud Host" value={domHost} onChange={(e) => setDomHost(e.target.value)} />
              <select className="select" value={domSsl} onChange={(e) => setDomSsl(e.target.value as 'valid' | 'expiring_soon' | 'expired')}>
                <option value="valid">SSL Valid</option><option value="expiring_soon">Expiring Soon</option><option value="expired">Expired</option>
              </select>
              <button className="btn btn-teal" type="submit">Add</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Domain</th><th>Client & Host</th><th>Uptime</th><th>Renewal</th><th>SSL</th><th>Action</th></tr></thead>
            <tbody>
              {domains.map((d) => (
                <tr key={d.id}>
                  <td><code>{d.domain_name}</code></td>
                  <td><strong>{d.client_name}</strong> ({d.hosting_provider})</td>
                  <td>{d.uptime_pct}%</td><td>{d.renewal_date}</td>
                  <td><span className={`badge ${d.ssl_status === 'valid' ? 'badge-active' : 'badge-danger'}`}>{d.ssl_status}</span></td>
                  <td><button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => renewDom.mutate(d.id)}>Renew +1Yr</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'pipelines' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Git Repositories, CI/CD Pipelines & Code Coverage</h3>
          <form onSubmit={(e) => { e.preventDefault(); addPipe.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Repo (e.g. boltoni/mobile-app)" value={repoName} onChange={(e) => setRepoName(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Branch" value={repoBranch} onChange={(e) => setRepoBranch(e.target.value)} />
              <select className="select" value={repoProv} onChange={(e) => setRepoProv(e.target.value)}>
                <option>GitHub Actions</option><option>GitLab CI</option><option>Bitbucket Pipelines</option>
              </select>
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" min="0" max="100" placeholder="Cov %" value={repoCov} onChange={(e) => setRepoCov(e.target.value)} />
              <button className="btn btn-teal" type="submit">Add Repo</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Repository</th><th>Provider</th><th>Coverage</th><th>Deploys</th><th>Build</th><th>Action</th></tr></thead>
            <tbody>
              {pipelines.map((p) => (
                <tr key={p.id}>
                  <td><strong>{p.repo_name}</strong> <code>({p.branch})</code></td><td>{p.provider}</td><td><strong>{p.coverage_pct}%</strong></td><td>{p.deploy_count}</td>
                  <td><span className={`badge ${p.build_status === 'passing' ? 'badge-active' : 'badge-danger'}`}>{p.build_status}</span></td>
                  <td><button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => triggerPipe.mutate(p.id)}>▶ Run Build</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'cloud' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Cloud Infrastructure & FinOps Spend (${(k?.cloud_monthly_spend ?? 0).toLocaleString()}/mo)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCloud.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={cldClient} onChange={(e) => setCldClient(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={cldProv} onChange={(e) => setCldProv(e.target.value)}>
                <option>AWS</option><option>GCP</option><option>Azure</option><option>Vercel</option><option>DigitalOcean</option>
              </select>
              <input className="input" placeholder="Resource" value={cldType} onChange={(e) => setCldType(e.target.value)} required />
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Region" value={cldReg} onChange={(e) => setCldReg(e.target.value)} />
              <input className="input" type="number" step="0.01" placeholder="$/mo" value={cldCost} onChange={(e) => setCldCost(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Add</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Client</th><th>Cloud & Resource</th><th>Region</th><th>Monthly Cost</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {cloud.map((c) => (
                <tr key={c.id}>
                  <td><strong>{c.client_name}</strong></td><td>{c.provider} • {c.resource_type}</td><td><code>{c.region}</code></td>
                  <td><strong>${Number(c.monthly_cost).toLocaleString()}/mo</strong></td>
                  <td><span className={`badge ${c.status === 'healthy' ? 'badge-active' : 'badge-warn'}`}>{c.status}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => toggleCloud.mutate(c.id)}>{c.status === 'healthy' ? 'Stop' : 'Start'}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'soc' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>SOC Cybersecurity Threat & Incident Response</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSoc.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client / Affected Host" value={socHost} onChange={(e) => setSocHost(e.target.value)} required />
            <select className="select" value={socThreat} onChange={(e) => setSocThreat(e.target.value)}>
              <option>Brute Force</option><option>DDoS Attack</option><option>SQLi Attempt</option><option>Ransomware</option><option>Phishing</option><option>IAM Anomaly</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={socSev} onChange={(e) => setSocSev(e.target.value as 'critical' | 'high' | 'medium' | 'low')}>
                <option value="critical">Critical</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option>
              </select>
              <input className="input" placeholder="Source IP" value={socIp} onChange={(e) => setSocIp(e.target.value)} />
              <button className="btn btn-teal" type="submit">Log Alert</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>SOC #</th><th>Host & Threat</th><th>Source IP</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {soc.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.incident_code}</code></td>
                  <td><strong>{s.threat_type}</strong> — {s.client_or_host}</td>
                  <td><code>{s.source_ip ?? '—'}</code></td>
                  <td><span className={`badge ${s.severity === 'critical' || s.severity === 'high' ? 'badge-danger' : 'badge-warn'}`}>{s.severity}</span></td>
                  <td><span className={`badge ${s.status === 'resolved' ? 'badge-active' : 'badge-warn'}`}>{s.status}</span></td>
                  <td>
                    {s.status !== 'resolved' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveSoc.mutate({ id: s.id, status: s.status === 'investigating' ? 'contained' : 'resolved' })}>
                        {s.status === 'investigating' ? 'Contain' : 'Resolve'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'slas' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Managed IT & SOC Support SLAs (MRR: ${(k?.sla_mrr ?? 0).toLocaleString()}/mo)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSla.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Account" value={slaClient} onChange={(e) => setSlaClient(e.target.value)} required />
            <input className="input" placeholder="SLA Plan Name" value={slaPlan} onChange={(e) => setSlaPlan(e.target.value)} />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="SLA mins" value={slaMins} onChange={(e) => setSlaMins(e.target.value)} />
              <input className="input" type="number" step="0.01" placeholder="$/mo" value={slaFee} onChange={(e) => setSlaFee(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Add SLA</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Client</th><th>Plan</th><th>Response SLA</th><th>Uptime Target</th><th>Monthly Fee</th><th>Status</th></tr></thead>
            <tbody>
              {slas.map((sl) => (
                <tr key={sl.id}>
                  <td><strong>{sl.client_name}</strong></td><td>{sl.plan_name}</td><td>{sl.response_sla_mins} mins</td><td>{sl.uptime_target_pct}%</td>
                  <td><strong>${Number(sl.monthly_fee).toLocaleString()}/mo</strong></td><td><span className="badge badge-active">{sl.status}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
