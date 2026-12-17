import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function RiskApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [title, setTitle] = useState('');
  const [cat, setCat] = useState<'cyber' | 'financial' | 'operational' | 'regulatory'>('cyber');
  const [like, setLike] = useState('4');
  const [imp, setImp] = useState('4');
  const [mit, setMit] = useState('');
  const [ctlName, setCtlName] = useState('');
  const [ctlOwner, setCtlOwner] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'risk'],
    queryFn: () =>
      apiRequest<{
        risks: Array<{ id: number; risk_code: string; title: string; category: string; likelihood: number; impact: number; score: number; mitigation: string | null; status: string }>;
        controls: Array<{ id: number; control_code: string; name: string; owner_name: string; effectiveness: string }>;
        kpis: { high_risks: number; open_risks: number; effective_controls: number };
      }>('/api/v1/risk/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'risk'] });

  const addRisk = useMutation({
    mutationFn: () => apiRequest('/api/v1/risk/risks', { method: 'POST', context: ctx, body: { title, category: cat, likelihood: Number(like), impact: Number(imp), mitigation: mit || null } }),
    onSuccess: () => { setTitle(''); setMit(''); inv(); },
  });

  const moveRisk = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/risk/risks/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addCtl = useMutation({
    mutationFn: () => apiRequest('/api/v1/risk/controls', { method: 'POST', context: ctx, body: { name: ctlName, owner_name: ctlOwner } }),
    onSuccess: () => { setCtlName(''); setCtlOwner(''); inv(); },
  });

  const cycleCtl = useMutation({
    mutationFn: ({ id, effectiveness }: { id: number; effectiveness: string }) =>
      apiRequest(`/api/v1/risk/controls/${id}/effectiveness`, { method: 'POST', context: ctx, body: { effectiveness } }),
    onSuccess: inv,
  });

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Enterprise Risk Management (ERM) & Internal Controls</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Score enterprise risks (Likelihood × Impact), execute mitigation plans, and audit internal controls.</p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv('erm-risk-register.csv', q.data?.risks ?? [])}>Export CSV</button>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card amber"><div className="kpi-label">High / Critical Risks (≥12)</div><div className="kpi-value">{q.data?.kpis.high_risks ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Open Risks</div><div className="kpi-value">{q.data?.kpis.open_risks ?? 0}</div></div>
        <div className="kpi-card"><div className="kpi-label">Effective Controls</div><div className="kpi-value">{q.data?.kpis.effective_controls ?? 0}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Risk Register</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRisk.mutate(); }} className="grid-2" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Risk Description" value={title} onChange={(e) => setTitle(e.target.value)} required />
            <select className="select" value={cat} onChange={(e) => setCat(e.target.value as 'cyber' | 'financial' | 'operational' | 'regulatory')}>
              <option value="cyber">Cybersecurity</option><option value="financial">Financial</option><option value="operational">Operational</option><option value="regulatory">Regulatory</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" min="1" max="5" value={like} onChange={(e) => setLike(e.target.value)} placeholder="Likelihood 1-5" />
              <input className="input" type="number" min="1" max="5" value={imp} onChange={(e) => setImp(e.target.value)} placeholder="Impact 1-5" />
            </div>
            <input className="input" placeholder="Mitigation Plan" value={mit} onChange={(e) => setMit(e.target.value)} />
            <button className="btn btn-teal" type="submit">Log Risk</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Risk</th><th>Score</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.risks ?? []).map((r) => (
                <tr key={r.id}>
                  <td><code>{r.risk_code}</code></td>
                  <td><strong>{r.title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{r.category}</div></td>
                  <td><span className={`badge ${r.score >= 12 ? 'badge-danger' : 'badge-warn'}`}>{r.score}/25</span></td>
                  <td><span className={`badge ${r.status === 'mitigated' ? 'badge-active' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>{r.status === 'open' && <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveRisk.mutate({ id: r.id, status: 'mitigated' })}>Mitigate</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Internal Controls Matrix</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCtl.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Control Name (e.g. Dual GL Approval)" value={ctlName} onChange={(e) => setCtlName(e.target.value)} required />
            <input className="input" placeholder="Control Owner" value={ctlOwner} onChange={(e) => setCtlOwner(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Add Control</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Control</th><th>Owner</th><th>Status</th><th>Audit</th></tr></thead>
            <tbody>
              {(q.data?.controls ?? []).map((c) => {
                const nextEff = c.effectiveness === 'effective' ? 'partial' : c.effectiveness === 'partial' ? 'ineffective' : 'effective';
                return (
                  <tr key={c.id}>
                    <td><code>{c.control_code}</code></td><td><strong>{c.name}</strong></td><td>{c.owner_name}</td>
                    <td><span className={`badge ${c.effectiveness === 'effective' ? 'badge-active' : c.effectiveness === 'partial' ? 'badge-warn' : 'badge-danger'}`}>{c.effectiveness}</span></td>
                    <td><button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => cycleCtl.mutate({ id: c.id, effectiveness: nextEff })}>Set {nextEff}</button></td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
