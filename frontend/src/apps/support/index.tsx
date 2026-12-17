import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function SupportApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [accName, setAccName] = useState('');
  const [health, setHealth] = useState('82');
  const [csm, setCsm] = useState('');
  const [wAcc, setWAcc] = useState('');
  const [wSku, setWSku] = useState('');
  const [wIssue, setWIssue] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'support'],
    queryFn: () =>
      apiRequest<{
        accounts: Array<{ id: number; account_name: string; health_score: number; tier: string; csm_owner: string; renewal_status: string }>;
        warranties: Array<{ id: number; claim_number: string; account_name: string; product_sku: string; issue_summary: string; status: string }>;
        kpis: { avg_health: number; at_risk_accounts: number; open_warranties: number };
      }>('/api/v1/support/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'support'] });

  const addAcc = useMutation({
    mutationFn: () => apiRequest('/api/v1/support/accounts', { method: 'POST', context: ctx, body: { account_name: accName, health_score: Number(health), csm_owner: csm } }),
    onSuccess: () => { setAccName(''); setCsm(''); inv(); },
  });

  const adjustHealth = useMutation({
    mutationFn: ({ id, health_score }: { id: number; health_score: number }) =>
      apiRequest(`/api/v1/support/accounts/${id}/health`, { method: 'POST', context: ctx, body: { health_score } }),
    onSuccess: inv,
  });

  const addWar = useMutation({
    mutationFn: () => apiRequest('/api/v1/support/warranties', { method: 'POST', context: ctx, body: { account_name: wAcc, product_sku: wSku, issue_summary: wIssue } }),
    onSuccess: () => { setWAcc(''); setWSku(''); setWIssue(''); inv(); },
  });

  const moveWar = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/support/warranties/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Customer Success Health & RMA Warranty Claims</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Monitor account health scores, identify renewal risks, and process RMA hardware/product warranties.</p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv('warranty-claims.csv', q.data?.warranties ?? [])}>Export CSV</button>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Avg Customer Health</div><div className="kpi-value">{q.data?.kpis.avg_health ?? 0}/100</div></div>
        <div className="kpi-card amber"><div className="kpi-label">At-Risk Renewals</div><div className="kpi-value">{q.data?.kpis.at_risk_accounts ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Open RMA Claims</div><div className="kpi-value">{q.data?.kpis.open_warranties ?? 0}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Customer Health Scorecard</h3>
          <form onSubmit={(e) => { e.preventDefault(); addAcc.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer Account" value={accName} onChange={(e) => setAccName(e.target.value)} required />
            <input className="input" type="number" min="0" max="100" placeholder="Health 0-100" value={health} onChange={(e) => setHealth(e.target.value)} required />
            <input className="input" placeholder="CSM Owner" value={csm} onChange={(e) => setCsm(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Add Account</button>
          </form>
          <table className="table">
            <thead><tr><th>Account</th><th>CSM</th><th>Health</th><th>Renewal</th><th>Adjust</th></tr></thead>
            <tbody>
              {(q.data?.accounts ?? []).map((a) => (
                <tr key={a.id}>
                  <td><strong>{a.account_name}</strong></td>
                  <td>{a.csm_owner}</td>
                  <td><strong>{a.health_score}%</strong></td>
                  <td><span className={`badge ${a.renewal_status === 'at_risk' ? 'badge-danger' : 'badge-active'}`}>{a.renewal_status}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 4 }}>
                      <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => adjustHealth.mutate({ id: a.id, health_score: Math.max(0, a.health_score - 10) })}>-10</button>
                      <button className="btn btn-teal" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => adjustHealth.mutate({ id: a.id, health_score: Math.min(100, a.health_score + 10) })}>+10</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>RMA & Warranty Claims</h3>
          <form onSubmit={(e) => { e.preventDefault(); addWar.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Account Name" value={wAcc} onChange={(e) => setWAcc(e.target.value)} required />
            <input className="input" placeholder="Product SKU" value={wSku} onChange={(e) => setWSku(e.target.value)} required />
            <input className="input" placeholder="Defect / Issue Summary" value={wIssue} onChange={(e) => setWIssue(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Log Claim</button>
          </form>
          <table className="table">
            <thead><tr><th>RMA #</th><th>Account</th><th>SKU</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.warranties ?? []).map((w) => (
                <tr key={w.id}>
                  <td><code>{w.claim_number}</code></td>
                  <td><strong>{w.account_name}</strong></td>
                  <td><code>{w.product_sku}</code></td>
                  <td><span className={`badge ${w.status === 'replaced' ? 'badge-active' : w.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{w.status}</span></td>
                  <td>{w.status !== 'replaced' && w.status !== 'rejected' && <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveWar.mutate({ id: w.id, status: w.status === 'submitted' ? 'approved' : 'replaced' })}>{w.status === 'submitted' ? 'Approve RMA' : 'Mark Replaced'}</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
