import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function FieldServiceApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'dispatches' | 'parts' | 'amcs'>('dispatches');
  const [site, setSite] = useState('');
  const [tech, setTech] = useState('');
  const [task, setTask] = useState('');
  const [amcCust, setAmcCust] = useState('');
  const [amcFee, setAmcFee] = useState('4800');
  const [partJob, setPartJob] = useState('');
  const [partSku, setPartSku] = useState('');
  const [partQty, setPartQty] = useState('1');
  const [partCost, setPartCost] = useState('45');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'fieldservice'],
    queryFn: () =>
      apiRequest<{
        dispatches: Array<{ id: number; job_number: string; customer_site: string; technician: string; service_task: string; status: string }>;
        amcs: Array<{ id: number; amc_number: string; customer_name: string; annual_fee: string; status: string }>;
        parts: Array<{ id: number; dispatch_id: number; job_number: string; customer_site: string; part_sku: string; qty: number; unit_cost: string }>;
      }>('/api/v1/fieldservice/overview', { context: ctx }),
  });

  const invalidate = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'fieldservice'] });

  const addDispatch = useMutation({
    mutationFn: () => apiRequest('/api/v1/fieldservice/dispatches', { method: 'POST', context: ctx, body: { customer_site: site, technician: tech, service_task: task } }),
    onSuccess: () => { setSite(''); setTech(''); setTask(''); invalidate(); },
  });

  const moveDispatch = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/fieldservice/dispatches/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: invalidate,
  });

  const addAmc = useMutation({
    mutationFn: () => apiRequest('/api/v1/fieldservice/amcs', { method: 'POST', context: ctx, body: { customer_name: amcCust, annual_fee: Number(amcFee) } }),
    onSuccess: () => { setAmcCust(''); invalidate(); },
  });

  const moveAmc = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/fieldservice/amcs/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: invalidate,
  });

  const addPart = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/fieldservice/parts', {
        method: 'POST',
        context: ctx,
        body: { dispatch_id: Number(partJob), part_sku: partSku, qty: Number(partQty), unit_cost: Number(partCost) },
      }),
    onSuccess: () => { setPartSku(''); invalidate(); },
  });

  const dispatches = q.data?.dispatches ?? [];
  const amcs = q.data?.amcs ?? [];
  const parts = q.data?.parts ?? [];
  const amcArr = amcs.filter((a) => a.status !== 'cancelled').reduce((acc, a) => acc + Number(a.annual_fee || 0), 0);
  const partsCost = parts.reduce((acc, p) => acc + p.qty * Number(p.unit_cost || 0), 0);

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Field Service Dispatch, Spare Parts & AMC Contracts</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Schedule technician jobs, log field spare-parts consumption, and manage recurring AMC renewals.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`fieldservice-${tab}.csv`, tab === 'dispatches' ? dispatches : tab === 'parts' ? parts : amcs)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Field Dispatches</div><div className="kpi-value">{dispatches.filter((d) => d.status !== 'completed').length}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Spare Parts Consumed</div><div className="kpi-value">${partsCost.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Active AMC Annual Value</div><div className="kpi-value">${amcArr.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
        <button className={`btn ${tab === 'dispatches' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('dispatches')}>Dispatch Board ({dispatches.length})</button>
        <button className={`btn ${tab === 'parts' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('parts')}>Spare Parts Usage ({parts.length})</button>
        <button className={`btn ${tab === 'amcs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('amcs')}>AMC Contracts ({amcs.length})</button>
      </div>

      {tab === 'dispatches' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Technician Dispatch Board</h3>
          <form onSubmit={(e) => { e.preventDefault(); addDispatch.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer Site" value={site} onChange={(e) => setSite(e.target.value)} required />
            <input className="input" placeholder="Technician Name" value={tech} onChange={(e) => setTech(e.target.value)} required />
            <input className="input" placeholder="Service Task" value={task} onChange={(e) => setTask(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Dispatch Tech</button>
          </form>
          <table className="table">
            <thead><tr><th>Job #</th><th>Site</th><th>Tech</th><th>Task</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {dispatches.map((d) => (
                <tr key={d.id}>
                  <td><code>{d.job_number}</code></td>
                  <td><strong>{d.customer_site}</strong></td>
                  <td>{d.technician}</td>
                  <td>{d.service_task}</td>
                  <td><span className={`badge ${d.status === 'completed' ? 'badge-active' : 'badge-warn'}`}>{d.status}</span></td>
                  <td>
                    {d.status !== 'completed' && (
                      <button className="btn btn-primary" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => moveDispatch.mutate({ id: d.id, status: d.status === 'scheduled' ? 'en_route' : 'completed' })}>
                        {d.status === 'scheduled' ? 'Mark En Route' : 'Complete'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'parts' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Field Spare Parts & Material Usage</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (partJob) addPart.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={partJob} onChange={(e) => setPartJob(e.target.value)} required>
              <option value="">Select Dispatch Job...</option>
              {dispatches.map((d) => <option key={d.id} value={d.id}>{d.job_number} — {d.customer_site}</option>)}
            </select>
            <input className="input" placeholder="Part SKU (e.g. FLT-HEPA-90)" value={partSku} onChange={(e) => setPartSku(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" min="1" placeholder="Qty" value={partQty} onChange={(e) => setPartQty(e.target.value)} required />
              <input className="input" type="number" step="0.01" placeholder="Unit $" value={partCost} onChange={(e) => setPartCost(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!partJob}>Log Part Consumption</button>
          </form>
          <table className="table">
            <thead><tr><th>Job #</th><th>Site</th><th>Part SKU</th><th>Qty</th><th>Unit Cost</th><th>Line Total</th></tr></thead>
            <tbody>
              {parts.map((p) => (
                <tr key={p.id}>
                  <td><code>{p.job_number}</code></td>
                  <td>{p.customer_site}</td>
                  <td><strong>{p.part_sku}</strong></td>
                  <td>{p.qty}</td>
                  <td>${Number(p.unit_cost).toFixed(2)}</td>
                  <td><strong>${(p.qty * Number(p.unit_cost)).toFixed(2)}</strong></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'amcs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Annual Maintenance Contracts (AMC)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addAmc.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer Account" value={amcCust} onChange={(e) => setAmcCust(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Annual Fee" value={amcFee} onChange={(e) => setAmcFee(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Create AMC</button>
          </form>
          <table className="table">
            <thead><tr><th>AMC #</th><th>Customer</th><th>Annual Fee</th><th>Status</th><th>Lifecycle</th></tr></thead>
            <tbody>
              {amcs.map((a) => (
                <tr key={a.id}>
                  <td><code>{a.amc_number}</code></td>
                  <td><strong>{a.customer_name}</strong></td>
                  <td>${Number(a.annual_fee).toLocaleString(undefined, { minimumFractionDigits: 2 })}</td>
                  <td><span className={`badge ${a.status === 'cancelled' ? 'badge-danger' : 'badge-active'}`}>{a.status}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 6 }}>
                      {a.status !== 'renewed' && <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveAmc.mutate({ id: a.id, status: 'renewed' })}>Renew</button>}
                      {a.status !== 'cancelled' && <button className="btn btn-danger" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveAmc.mutate({ id: a.id, status: 'cancelled' })}>Cancel</button>}
                    </div>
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
