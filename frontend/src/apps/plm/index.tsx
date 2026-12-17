import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function PlmApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [prodName, setProdName] = useState('');
  const [owner, setOwner] = useState('R&D Lab');
  const [ecoProd, setEcoProd] = useState('');
  const [ecoTitle, setEcoTitle] = useState('');
  const [ecoReason, setEcoReason] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'plm'],
    queryFn: () =>
      apiRequest<{
        products: Array<{ id: number; sku_code: string; name: string; stage: string; revision: string; owner_name: string }>;
        ecos: Array<{ id: number; eco_number: string; sku_code: string | null; product_name: string | null; title: string; reason: string | null; status: string }>;
        kpis: { in_production: number; in_rd: number; open_ecos: number };
      }>('/api/v1/plm/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'plm'] });

  const addProd = useMutation({
    mutationFn: () => apiRequest('/api/v1/plm/products', { method: 'POST', context: ctx, body: { name: prodName, owner_name: owner } }),
    onSuccess: () => { setProdName(''); inv(); },
  });

  const advance = useMutation({
    mutationFn: ({ id, stage }: { id: number; stage: string }) => apiRequest(`/api/v1/plm/products/${id}/stage`, { method: 'POST', context: ctx, body: { stage } }),
    onSuccess: inv,
  });

  const bumpRev = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/plm/products/${id}/bump-revision`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addEco = useMutation({
    mutationFn: () => apiRequest('/api/v1/plm/ecos', { method: 'POST', context: ctx, body: { product_id: ecoProd ? Number(ecoProd) : null, title: ecoTitle, reason: ecoReason } }),
    onSuccess: () => { setEcoTitle(''); setEcoReason(''); inv(); },
  });

  const moveEco = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/plm/ecos/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const nextStage = (s: string) => (s === 'concept' ? 'prototype' : s === 'prototype' ? 'pilot' : s === 'pilot' ? 'production' : 'eol');

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Product Lifecycle Management (PLM) & ECOs</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Manage R&D stage-gates, product revisions, and Engineering Change Orders (ECO).</p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv('plm-ecos.csv', q.data?.ecos ?? [])}>Export CSV</button>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Products in R&D</div><div className="kpi-value">{q.data?.kpis.in_rd ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">In Production</div><div className="kpi-value">{q.data?.kpis.in_production ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Open ECOs</div><div className="kpi-value">{q.data?.kpis.open_ecos ?? 0}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>R&D Product Pipeline</h3>
          <form onSubmit={(e) => { e.preventDefault(); addProd.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Product Name" value={prodName} onChange={(e) => setProdName(e.target.value)} required />
            <input className="input" placeholder="R&D Owner" value={owner} onChange={(e) => setOwner(e.target.value)} />
            <button className="btn btn-teal" type="submit">Add Product</button>
          </form>
          <table className="table">
            <thead><tr><th>SKU</th><th>Product</th><th>Stage</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.products ?? []).map((p) => (
                <tr key={p.id}>
                  <td><code>{p.sku_code}</code></td>
                  <td><strong>{p.name}</strong> ({p.revision})</td>
                  <td><span className={`badge ${p.stage === 'production' ? 'badge-active' : 'badge-warn'}`}>{p.stage}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 5 }}>
                      {p.stage !== 'eol' && <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => advance.mutate({ id: p.id, stage: nextStage(p.stage) })}>Promote</button>}
                      <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => bumpRev.mutate(p.id)}>+Rev</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Engineering Change Orders (ECO)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEco.mutate(); }} className="grid-2" style={{ marginBottom: 14 }}>
            <select className="select" value={ecoProd} onChange={(e) => setEcoProd(e.target.value)}>
              <option value="">All / General Product</option>
              {(q.data?.products ?? []).map((p) => <option key={p.id} value={p.id}>{p.sku_code} — {p.name}</option>)}
            </select>
            <input className="input" placeholder="ECO Change Title" value={ecoTitle} onChange={(e) => setEcoTitle(e.target.value)} required />
            <input className="input" placeholder="Engineering Reason" value={ecoReason} onChange={(e) => setEcoReason(e.target.value)} />
            <button className="btn btn-primary" type="submit">Submit ECO</button>
          </form>
          <table className="table">
            <thead><tr><th>ECO #</th><th>Change</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.ecos ?? []).map((e) => (
                <tr key={e.id}>
                  <td><code>{e.eco_number}</code></td>
                  <td><strong>{e.title}</strong></td>
                  <td><span className={`badge ${e.status === 'implemented' ? 'badge-active' : 'badge-warn'}`}>{e.status}</span></td>
                  <td>{e.status !== 'implemented' && <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveEco.mutate({ id: e.id, status: e.status === 'review' ? 'approved' : 'implemented' })}>{e.status === 'review' ? 'Approve' : 'Implement'}</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
