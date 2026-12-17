import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function TravelApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [traveler, setTraveler] = useState('');
  const [dest, setDest] = useState('');
  const [purpose, setPurpose] = useState('');
  const [budget, setBudget] = useState('1800');
  const [pdTrip, setPdTrip] = useState('');
  const [pdCat, setPdCat] = useState<'flight' | 'hotel' | 'meals' | 'transport'>('flight');
  const [pdAmt, setPdAmt] = useState('450');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'travel'],
    queryFn: () =>
      apiRequest<{
        trips: Array<{ id: number; trip_code: string; traveler_name: string; destination: string; purpose: string; estimated_budget: string; status: string }>;
        per_diems: Array<{ id: number; trip_code: string; traveler_name: string; category: string; amount: string; currency: string }>;
        kpis: { approved_budget: number; pending_trips: number; logged_expenses: number };
      }>('/api/v1/travel/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'travel'] });

  const addTrip = useMutation({
    mutationFn: () => apiRequest('/api/v1/travel/trips', { method: 'POST', context: ctx, body: { traveler_name: traveler, destination: dest, purpose, estimated_budget: Number(budget) } }),
    onSuccess: () => { setTraveler(''); setDest(''); setPurpose(''); inv(); },
  });

  const decideTrip = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/travel/trips/${id}/decide`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addPd = useMutation({
    mutationFn: () => apiRequest('/api/v1/travel/per-diems', { method: 'POST', context: ctx, body: { trip_id: Number(pdTrip), category: pdCat, amount: Number(pdAmt) } }),
    onSuccess: inv,
  });

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Corporate Travel Desk & Per-Diem Management</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Authorize employee business travel, enforce destination budgets, and track per-diem expenses.</p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv('travel-requests.csv', q.data?.trips ?? [])}>Export CSV</button>
      </div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Approved Travel Budget</div><div className="kpi-value">${(q.data?.kpis.approved_budget ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Pending Approvals</div><div className="kpi-value">{q.data?.kpis.pending_trips ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Logged Per-Diem Spend</div><div className="kpi-value">${(q.data?.kpis.logged_expenses ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Travel Authorization Requests</h3>
          <form onSubmit={(e) => { e.preventDefault(); addTrip.mutate(); }} className="grid-2" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Traveler Name" value={traveler} onChange={(e) => setTraveler(e.target.value)} required />
            <input className="input" placeholder="Destination (e.g. London, UK)" value={dest} onChange={(e) => setDest(e.target.value)} required />
            <input className="input" placeholder="Business Purpose" value={purpose} onChange={(e) => setPurpose(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Budget ($)" value={budget} onChange={(e) => setBudget(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Submit Request</button>
          </form>
          <table className="table">
            <thead><tr><th>Trip #</th><th>Traveler</th><th>Destination</th><th>Budget</th><th>Status</th><th>Decision</th></tr></thead>
            <tbody>
              {(q.data?.trips ?? []).map((t) => (
                <tr key={t.id}>
                  <td><code>{t.trip_code}</code></td>
                  <td><strong>{t.traveler_name}</strong></td>
                  <td>{t.destination}</td>
                  <td>${Number(t.estimated_budget).toFixed(2)}</td>
                  <td><span className={`badge ${t.status === 'approved' || t.status === 'completed' ? 'badge-active' : t.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{t.status}</span></td>
                  <td>
                    {t.status === 'requested' && (
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-teal" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => decideTrip.mutate({ id: t.id, status: 'approved' })}>Approve</button>
                        <button className="btn btn-danger" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => decideTrip.mutate({ id: t.id, status: 'rejected' })}>Reject</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Per-Diem & Trip Expenses</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (pdTrip) addPd.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={pdTrip} onChange={(e) => setPdTrip(e.target.value)} required>
              <option value="">Select Trip...</option>
              {(q.data?.trips ?? []).map((t) => <option key={t.id} value={t.id}>{t.trip_code} — {t.traveler_name}</option>)}
            </select>
            <select className="select" value={pdCat} onChange={(e) => setPdCat(e.target.value as 'flight' | 'hotel' | 'meals' | 'transport')}>
              <option value="flight">Flight</option><option value="hotel">Hotel</option><option value="meals">Meals</option><option value="transport">Transport</option>
            </select>
            <input className="input" type="number" step="0.01" value={pdAmt} onChange={(e) => setPdAmt(e.target.value)} required />
            <button className="btn btn-primary" type="submit" disabled={!pdTrip}>Log Expense</button>
          </form>
          <table className="table">
            <thead><tr><th>Trip #</th><th>Traveler</th><th>Category</th><th>Amount</th></tr></thead>
            <tbody>
              {(q.data?.per_diems ?? []).map((p) => (
                <tr key={p.id}><td><code>{p.trip_code}</code></td><td>{p.traveler_name}</td><td>{p.category}</td><td><strong>${Number(p.amount).toFixed(2)}</strong></td></tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
