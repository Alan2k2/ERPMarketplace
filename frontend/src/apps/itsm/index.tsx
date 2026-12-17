import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function ItsmApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [chgTitle, setChgTitle] = useState(''); const [risk, setRisk] = useState('medium');
  const [ciName, setCiName] = useState(''); const [ciType, setCiType] = useState('software_license'); const [seats, setSeats] = useState('25');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'itsm'],
    queryFn: () => apiRequest<{
      changes: Array<{ id: number; change_number: string; title: string; risk_level: string; status: string }>;
      cmdb: Array<{ id: number; ci_name: string; ci_type: string; seats_or_units: number; status: string }>;
    }>('/api/v1/itsm/overview', { context: ctx }),
  });

  const addChg = useMutation({
    mutationFn: () => apiRequest('/api/v1/itsm/changes', { method: 'POST', context: ctx, body: { title: chgTitle, risk_level: risk } }),
    onSuccess: () => { setChgTitle(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'itsm'] }); },
  });

  const moveChg = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/itsm/changes/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'itsm'] }),
  });

  const addCi = useMutation({
    mutationFn: () => apiRequest('/api/v1/itsm/cmdb', { method: 'POST', context: ctx, body: { ci_name: ciName, ci_type: ciType, seats_or_units: Number(seats) } }),
    onSuccess: () => { setCiName(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'itsm'] }); },
  });

  const retireCi = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/itsm/cmdb/${id}/retire`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'itsm'] }),
  });

  const totalSeats = (q.data?.cmdb ?? []).filter((c) => c.status === 'active').reduce((a, b) => a + b.seats_or_units, 0);

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">ITSM Change Management & IT Assets (CMDB)</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>IT change requests with CAB approvals and hardware/software license inventory.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Licensed Seats / Units</div><div className="kpi-value">{totalSeats}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Change Requests (RFC)</div><div className="kpi-value">{(q.data?.changes ?? []).length}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Change Requests (CAB)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addChg.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Change title" value={chgTitle} onChange={(e) => setChgTitle(e.target.value)} required />
            <select className="select" value={risk} onChange={(e) => setRisk(e.target.value)}><option value="low">Low Risk</option><option value="medium">Medium Risk</option><option value="high">High Risk</option></select>
            <button className="btn btn-teal" type="submit">Submit RFC</button>
          </form>
          <table className="table"><thead><tr><th>RFC #</th><th>Title</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.changes ?? []).map((c) => <tr key={c.id}><td><strong>{c.change_number}</strong></td><td>{c.title}</td><td><span className={`badge ${c.status === 'deployed' ? 'badge-active' : 'badge-warn'}`}>{c.status}</span></td><td>{c.status !== 'deployed' && <button className="btn btn-primary" onClick={() => moveChg.mutate({ id: c.id, status: c.status === 'requested' ? 'approved' : 'deployed' })}>{c.status === 'requested' ? 'CAB Approve' : 'Mark Deployed'}</button>}</td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>CMDB & Software Licenses</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCi.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="e.g. Microsoft 365 E5" value={ciName} onChange={(e) => setCiName(e.target.value)} required />
            <select className="select" value={ciType} onChange={(e) => setCiType(e.target.value)}><option value="software_license">Software License</option><option value="server">Server</option><option value="laptop">Laptop</option><option value="cloud">Cloud Cluster</option></select>
            <input className="input" type="number" min="1" value={seats} onChange={(e) => setSeats(e.target.value)} />
            <button className="btn btn-primary" type="submit">Add CMDB Item</button>
          </form>
          <table className="table"><thead><tr><th>CI Name</th><th>Type</th><th>Seats / Units</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.cmdb ?? []).map((ci) => <tr key={ci.id}><td><strong>{ci.ci_name}</strong></td><td><code>{ci.ci_type}</code></td><td>{ci.seats_or_units}</td><td><span className={`badge ${ci.status === 'active' ? 'badge-active' : 'badge-muted'}`}>{ci.status}</span></td><td>{ci.status === 'active' && <button className="btn btn-danger" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => retireCi.mutate(ci.id)}>Retire</button>}</td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
