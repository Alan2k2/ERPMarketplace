import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function MaintenanceApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [eqName, setEqName] = useState('');
  const [loc, setLoc] = useState('Main Plant');
  const [crit, setCrit] = useState<'low' | 'medium' | 'high' | 'critical'>('high');
  const [woEq, setWoEq] = useState('');
  const [woTitle, setWoTitle] = useState('');
  const [woType, setWoType] = useState<'preventive' | 'corrective' | 'breakdown'>('preventive');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'maintenance'],
    queryFn: () =>
      apiRequest<{
        equipment: Array<{ id: number; asset_tag: string; name: string; location: string; criticality: string; status: string }>;
        work_orders: Array<{ id: number; wo_number: string; asset_tag: string | null; equipment_name: string | null; title: string; wo_type: string; status: string }>;
        kpis: { operational: number; down_or_maint: number; open_wos: number };
      }>('/api/v1/maintenance/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'maintenance'] });

  const addEq = useMutation({
    mutationFn: () => apiRequest('/api/v1/maintenance/equipment', { method: 'POST', context: ctx, body: { name: eqName, location: loc, criticality: crit } }),
    onSuccess: () => { setEqName(''); inv(); },
  });

  const moveEq = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/maintenance/equipment/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addWo = useMutation({
    mutationFn: () => apiRequest('/api/v1/maintenance/work-orders', { method: 'POST', context: ctx, body: { equipment_id: woEq ? Number(woEq) : null, title: woTitle, wo_type: woType } }),
    onSuccess: () => { setWoTitle(''); inv(); },
  });

  const moveWo = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/maintenance/work-orders/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Plant Maintenance & CMMS</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Industrial equipment uptime tracking, preventive maintenance schedules, and breakdown work orders.</p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv('cmms-workorders.csv', q.data?.work_orders ?? [])}>Export CSV</button>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Operational Equipment</div><div className="kpi-value">{q.data?.kpis.operational ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Down / In Maintenance</div><div className="kpi-value">{q.data?.kpis.down_or_maint ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Open Maintenance WOs</div><div className="kpi-value">{q.data?.kpis.open_wos ?? 0}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Equipment Registry</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEq.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Machine / Asset Name" value={eqName} onChange={(e) => setEqName(e.target.value)} required />
            <input className="input" placeholder="Location" value={loc} onChange={(e) => setLoc(e.target.value)} />
            <select className="select" value={crit} onChange={(e) => setCrit(e.target.value as 'low' | 'medium' | 'high' | 'critical')}>
              <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option>
            </select>
            <button className="btn btn-teal" type="submit">Register Equipment</button>
          </form>
          <table className="table">
            <thead><tr><th>Tag</th><th>Equipment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.equipment ?? []).map((e) => (
                <tr key={e.id}>
                  <td><code>{e.asset_tag}</code></td>
                  <td><strong>{e.name}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{e.location} • {e.criticality}</div></td>
                  <td><span className={`badge ${e.status === 'operational' ? 'badge-active' : 'badge-danger'}`}>{e.status}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveEq.mutate({ id: e.id, status: e.status === 'operational' ? 'maintenance' : 'operational' })}>{e.status === 'operational' ? 'Set Maint.' : 'Set Operational'}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Maintenance Work Orders</h3>
          <form onSubmit={(e) => { e.preventDefault(); addWo.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={woEq} onChange={(e) => setWoEq(e.target.value)}>
              <option value="">General Facility</option>
              {(q.data?.equipment ?? []).map((e) => <option key={e.id} value={e.id}>{e.asset_tag} — {e.name}</option>)}
            </select>
            <input className="input" placeholder="Work Order Task" value={woTitle} onChange={(e) => setWoTitle(e.target.value)} required />
            <select className="select" value={woType} onChange={(e) => setWoType(e.target.value as 'preventive' | 'corrective' | 'breakdown')}>
              <option value="preventive">Preventive</option><option value="corrective">Corrective</option><option value="breakdown">Breakdown</option>
            </select>
            <button className="btn btn-primary" type="submit">Create WO</button>
          </form>
          <table className="table">
            <thead><tr><th>WO #</th><th>Task</th><th>Type</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.work_orders ?? []).map((w) => (
                <tr key={w.id}>
                  <td><code>{w.wo_number}</code></td>
                  <td><strong>{w.title}</strong></td>
                  <td>{w.wo_type}</td>
                  <td><span className={`badge ${w.status === 'completed' ? 'badge-active' : 'badge-warn'}`}>{w.status}</span></td>
                  <td>{w.status !== 'completed' && <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveWo.mutate({ id: w.id, status: w.status === 'open' ? 'in_progress' : 'completed' })}>{w.status === 'open' ? 'Start' : 'Complete'}</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
