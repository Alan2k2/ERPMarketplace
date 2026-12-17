import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function QmsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'ncrs' | 'audits'>('ncrs');
  const [title, setTitle] = useState('');
  const [severity, setSeverity] = useState<'minor' | 'major' | 'critical'>('major');
  const [capa, setCapa] = useState('');
  const [standard, setStandard] = useState('ISO 9001:2015');
  const [scope, setScope] = useState('');
  const [auditor, setAuditor] = useState('');

  const ncrQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'qms'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; ncr_number: string; title: string; severity: string; capa_action: string | null; status: string }>;
      }>('/api/v1/qms/ncrs', { context: ctx }),
  });

  const auditQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'qms-audits'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; audit_code: string; standard: string; scope: string; auditor: string; score: number; status: string }>;
        kpis: { total_audits: number; passed: number; avg_score: number };
      }>('/api/v1/qms/audits', { context: ctx }),
  });

  const addNcr = useMutation({
    mutationFn: () => apiRequest('/api/v1/qms/ncrs', { method: 'POST', context: ctx, body: { title, severity, capa_action: capa || null } }),
    onSuccess: () => { setTitle(''); setCapa(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'qms'] }); },
  });

  const moveNcr = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/qms/ncrs/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'qms'] }),
  });

  const addAudit = useMutation({
    mutationFn: () => apiRequest('/api/v1/qms/audits', { method: 'POST', context: ctx, body: { standard, scope, auditor } }),
    onSuccess: () => { setScope(''); setAuditor(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'qms-audits'] }); },
  });

  const scoreAudit = useMutation({
    mutationFn: ({ id, score }: { id: number; score: number }) => apiRequest(`/api/v1/qms/audits/${id}/complete`, { method: 'POST', context: ctx, body: { score } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'qms-audits'] }),
  });

  const rows = ncrQ.data?.data ?? [];
  const audits = auditQ.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Quality Assurance, NCR/CAPA & ISO Internal Audits</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            ISO 9001/14001 non-conformance tracking, root-cause CAPA execution, and scored internal compliance audits.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`qms-${tab}.csv`, tab === 'ncrs' ? rows : audits)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Open NCR / CAPA</div><div className="kpi-value">{rows.filter((r) => r.status !== 'closed').length}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">ISO Audits Passed</div><div className="kpi-value">{auditQ.data?.kpis.passed ?? 0} / {auditQ.data?.kpis.total_audits ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Avg Audit Score</div><div className="kpi-value">{auditQ.data?.kpis.avg_score ?? 0}%</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
        <button className={`btn ${tab === 'ncrs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('ncrs')}>NCR & CAPA Register ({rows.length})</button>
        <button className={`btn ${tab === 'audits' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('audits')}>ISO Internal Audits ({audits.length})</button>
      </div>

      {tab === 'ncrs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Log Non-Conformance Report (NCR)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addNcr.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <input className="input" placeholder="Non-conformance description" value={title} onChange={(e) => setTitle(e.target.value)} required />
            <select className="select" value={severity} onChange={(e) => setSeverity(e.target.value as 'minor' | 'major' | 'critical')}>
              <option value="minor">Minor</option><option value="major">Major</option><option value="critical">Critical</option>
            </select>
            <input className="input" placeholder="Corrective / Preventive Action (CAPA)" value={capa} onChange={(e) => setCapa(e.target.value)} />
            <button className="btn btn-teal" type="submit">Log NCR</button>
          </form>
          <table className="table">
            <thead><tr><th>NCR #</th><th>Finding</th><th>Severity</th><th>CAPA Plan</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.id}>
                  <td><code>{r.ncr_number}</code></td>
                  <td><strong>{r.title}</strong></td>
                  <td><span className={`badge ${r.severity === 'critical' ? 'badge-danger' : r.severity === 'major' ? 'badge-warn' : 'badge-muted'}`}>{r.severity}</span></td>
                  <td>{r.capa_action ?? '—'}</td>
                  <td><span className={`badge ${r.status === 'closed' ? 'badge-active' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>
                    {r.status !== 'closed' && (
                      <button className="btn btn-primary" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => moveNcr.mutate({ id: r.id, status: r.status === 'open' ? 'capa_in_progress' : 'closed' })}>
                        {r.status === 'open' ? 'Start CAPA' : 'Verify & Close'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'audits' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Schedule & Score Internal ISO Audits</h3>
          <form onSubmit={(e) => { e.preventDefault(); addAudit.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <select className="select" value={standard} onChange={(e) => setStandard(e.target.value)}>
              <option value="ISO 9001:2015">ISO 9001:2015 (Quality)</option>
              <option value="ISO 27001:2022">ISO 27001:2022 (InfoSec)</option>
              <option value="ISO 14001:2015">ISO 14001:2015 (Environment)</option>
              <option value="GMP / FDA">GMP / FDA Compliance</option>
            </select>
            <input className="input" placeholder="Audit Scope (e.g. Assembly Line A)" value={scope} onChange={(e) => setScope(e.target.value)} required />
            <input className="input" placeholder="Lead Auditor" value={auditor} onChange={(e) => setAuditor(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Schedule Audit</button>
          </form>
          <table className="table">
            <thead><tr><th>Audit #</th><th>Standard</th><th>Scope</th><th>Auditor</th><th>Score</th><th>Status</th><th>Complete</th></tr></thead>
            <tbody>
              {audits.map((a) => (
                <tr key={a.id}>
                  <td><code>{a.audit_code}</code></td>
                  <td><strong>{a.standard}</strong></td>
                  <td>{a.scope}</td>
                  <td>{a.auditor}</td>
                  <td><strong>{a.score}%</strong></td>
                  <td><span className={`badge ${a.status === 'passed' ? 'badge-active' : a.status === 'failed' ? 'badge-danger' : 'badge-warn'}`}>{a.status}</span></td>
                  <td>
                    {a.status === 'scheduled' && (
                      <div style={{ display: 'flex', gap: 6 }}>
                        <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => scoreAudit.mutate({ id: a.id, score: 92 })}>Pass (92%)</button>
                        <button className="btn btn-danger" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => scoreAudit.mutate({ id: a.id, score: 65 })}>Fail (65%)</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
