import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function BillingApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [planName, setPlanName] = useState('');
  const [cycle, setCycle] = useState<'monthly' | 'quarterly' | 'annual'>('monthly');
  const [price, setPrice] = useState('499');
  const [cust, setCust] = useState('');
  const [metric, setMetric] = useState('API Calls (1k)');
  const [units, setUnits] = useState('120');
  const [rate, setRate] = useState('2.50');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'billing'],
    queryFn: () =>
      apiRequest<{
        plans: Array<{ id: number; plan_code: string; name: string; billing_cycle: string; base_price: string; status: string }>;
        meters: Array<{ id: number; customer_name: string; metric_name: string; units_used: string; unit_rate: string; total_charge: string; status: string }>;
        kpis: { active_plans: number; unbilled_total: number; invoiced_total: number };
      }>('/api/v1/billing/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'billing'] });

  const addPlan = useMutation({
    mutationFn: () => apiRequest('/api/v1/billing/plans', { method: 'POST', context: ctx, body: { name: planName, billing_cycle: cycle, base_price: Number(price) } }),
    onSuccess: () => { setPlanName(''); inv(); },
  });

  const addMeter = useMutation({
    mutationFn: () => apiRequest('/api/v1/billing/meters', { method: 'POST', context: ctx, body: { customer_name: cust, metric_name: metric, units_used: Number(units), unit_rate: Number(rate) } }),
    onSuccess: () => { setCust(''); inv(); },
  });

  const invoiceMeter = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/billing/meters/${id}/invoice`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const togglePlan = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/billing/plans/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const invoiceAll = useMutation({
    mutationFn: () => apiRequest('/api/v1/billing/meters/invoice-all', { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Recurring Billing Plans & Usage Metering</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Configure subscription tiers, meter customer usage, and convert unbilled consumption to invoices.</p>
        </div>
        <div style={{ display: 'flex', gap: 8 }}>
          <button className="btn btn-teal" onClick={() => invoiceAll.mutate()}>Invoice All Unbilled</button>
          <button className="btn btn-outline" onClick={() => exportToCsv('billing-meters.csv', q.data?.meters ?? [])}>Export CSV</button>
        </div>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Billing Plans</div><div className="kpi-value">{q.data?.kpis.active_plans ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Unbilled Usage Revenue</div><div className="kpi-value">${(q.data?.kpis.unbilled_total ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Invoiced Usage Revenue</div><div className="kpi-value">${(q.data?.kpis.invoiced_total ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Recurring Plans</h3>
          <form onSubmit={(e) => { e.preventDefault(); addPlan.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Plan Name" value={planName} onChange={(e) => setPlanName(e.target.value)} required />
            <select className="select" value={cycle} onChange={(e) => setCycle(e.target.value as 'monthly' | 'quarterly' | 'annual')}>
              <option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annual">Annual</option>
            </select>
            <input className="input" type="number" step="0.01" value={price} onChange={(e) => setPrice(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Create Plan</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Plan</th><th>Cycle</th><th>Base Price</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.plans ?? []).map((p) => (
                <tr key={p.id}>
                  <td><code>{p.plan_code}</code></td><td><strong>{p.name}</strong></td><td>{p.billing_cycle}</td><td>${Number(p.base_price).toFixed(2)}</td>
                  <td><span className={`badge ${p.status === 'active' ? 'badge-active' : 'badge-muted'}`}>{p.status}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => togglePlan.mutate(p.id)}>{p.status === 'active' ? 'Archive' : 'Activate'}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Usage-Based Metering</h3>
          <form onSubmit={(e) => { e.preventDefault(); addMeter.mutate(); }} className="grid-2" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer Name" value={cust} onChange={(e) => setCust(e.target.value)} required />
            <input className="input" placeholder="Metric (e.g. Storage GB)" value={metric} onChange={(e) => setMetric(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Units" value={units} onChange={(e) => setUnits(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Rate ($)" value={rate} onChange={(e) => setRate(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Record Usage</button>
          </form>
          <table className="table">
            <thead><tr><th>Customer</th><th>Metric</th><th>Charge</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.meters ?? []).map((m) => (
                <tr key={m.id}>
                  <td><strong>{m.customer_name}</strong></td>
                  <td>{m.metric_name} ({Number(m.units_used)})</td>
                  <td><strong>${Number(m.total_charge).toFixed(2)}</strong></td>
                  <td><span className={`badge ${m.status === 'invoiced' ? 'badge-active' : 'badge-warn'}`}>{m.status}</span></td>
                  <td>{m.status === 'unbilled' && <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => invoiceMeter.mutate(m.id)}>Mark Invoiced</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
