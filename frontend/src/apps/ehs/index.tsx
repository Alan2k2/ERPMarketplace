import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function EhsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [incTitle, setIncTitle] = useState(''); const [sev, setSev] = useState('medium');
  const [source, setSource] = useState(''); const [co2, setCo2] = useState(''); const [period, setPeriod] = useState('2026-Q4');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'ehs'],
    queryFn: () => apiRequest<{
      incidents: Array<{ id: number; incident_code: string; title: string; severity: string; status: string }>;
      emissions: Array<{ id: number; scope_type: string; source: string; co2e_kg: string; period: string }>;
    }>('/api/v1/ehs/overview', { context: ctx }),
  });

  const addInc = useMutation({
    mutationFn: () => apiRequest('/api/v1/ehs/incidents', { method: 'POST', context: ctx, body: { title: incTitle, severity: sev } }),
    onSuccess: () => { setIncTitle(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ehs'] }); },
  });

  const closeInc = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/ehs/incidents/${id}/close`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ehs'] }),
  });

  const addEm = useMutation({
    mutationFn: () => apiRequest('/api/v1/ehs/emissions', { method: 'POST', context: ctx, body: { source, co2e_kg: Number(co2), period } }),
    onSuccess: () => { setSource(''); setCo2(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ehs'] }); },
  });

  const totalCo2 = (q.data?.emissions ?? []).reduce((a, b) => a + Number(b.co2e_kg), 0);

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Health & Safety (EHS) & Sustainability ESG</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Safety incident reporting, corrective actions, and corporate carbon emissions (CO2e) ledger.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Total Logged Emissions</div><div className="kpi-value">{totalCo2.toLocaleString()} kg CO2e</div></div>
        <div className="kpi-card amber"><div className="kpi-label">EHS Safety Incidents</div><div className="kpi-value">{(q.data?.incidents ?? []).length}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Safety Incidents</h3>
          <form onSubmit={(e) => { e.preventDefault(); addInc.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Incident description" value={incTitle} onChange={(e) => setIncTitle(e.target.value)} required />
            <select className="select" value={sev} onChange={(e) => setSev(e.target.value)}><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select>
            <button className="btn btn-teal" type="submit">Log Incident</button>
          </form>
          <table className="table"><thead><tr><th>#</th><th>Title</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.incidents ?? []).map((i) => <tr key={i.id}><td><strong>{i.incident_code}</strong></td><td>{i.title}</td><td style={{ textTransform: 'uppercase' }}>{i.severity}</td><td><span className={`badge ${i.status === 'closed' ? 'badge-active' : 'badge-danger'}`}>{i.status}</span></td><td>{i.status !== 'closed' && <button className="btn btn-outline" onClick={() => closeInc.mutate(i.id)}>Close</button>}</td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>ESG Carbon Emissions</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEm.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Source (e.g. Grid Power)" value={source} onChange={(e) => setSource(e.target.value)} required />
            <input className="input" type="number" placeholder="kg CO2e" value={co2} onChange={(e) => setCo2(e.target.value)} required />
            <input className="input" value={period} onChange={(e) => setPeriod(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Record Emission</button>
          </form>
          <table className="table"><thead><tr><th>Scope</th><th>Source</th><th>CO2e (kg)</th><th>Period</th></tr></thead><tbody>
            {(q.data?.emissions ?? []).map((e) => <tr key={e.id}><td><code>{e.scope_type}</code></td><td>{e.source}</td><td><strong>{Number(e.co2e_kg).toFixed(1)}</strong></td><td>{e.period}</td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
