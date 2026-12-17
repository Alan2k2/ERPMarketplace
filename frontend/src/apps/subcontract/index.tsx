import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function SubcontractApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'subs' | 'rabills' | 'equipment' | 'muster'>('rabills');

  const [subName, setSubName] = useState('');
  const [trade, setTrade] = useState<'civil' | 'electrical' | 'plumbing' | 'hvac' | 'steel' | 'finishing'>('civil');
  const [subVal, setSubVal] = useState('450000');
  const [retPct, setRetPct] = useState('5');

  const [raSub, setRaSub] = useState('');
  const [raSite, setRaSite] = useState('');
  const [raAmt, setRaAmt] = useState('85000');

  const [eqSite, setEqSite] = useState('');
  const [eqName, setEqName] = useState('');
  const [eqOp, setEqOp] = useState('');
  const [eqHrs, setEqHrs] = useState('16');
  const [eqRate, setEqRate] = useState('120');

  const [mSub, setMSub] = useState('');
  const [mSite, setMSite] = useState('');
  const [mSkilled, setMSkilled] = useState('18');
  const [mUnskilled, setMUnskilled] = useState('24');
  const [mWage, setMWage] = useState('4200');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'subcontract'],
    queryFn: () =>
      apiRequest<{
        subcontractors: Array<{ id: number; sub_code: string; company_name: string; trade: string; contract_value: string; retention_pct: string; status: string }>;
        ra_bills: Array<{ id: number; ra_number: string; subcontractor_name: string; trade: string; site_name: string; work_certified_amount: string; retention_held: string; net_payable: string; status: string; retention_released: boolean }>;
        equipment_logs: Array<{ id: number; site_name: string; equipment_name: string; operator_name: string; hours_used: string; hourly_rate: string; total_cost: string; status: string }>;
        muster_rolls: Array<{ id: number; subcontractor_name: string; trade: string; site_name: string; work_date: string; skilled_workers: number; unskilled_workers: number; daily_wage_total: string }>;
        kpis: { active_subcontractors: number; total_retention_held: number; pending_ra_payable: number; equipment_cost: number; muster_wage_total: number };
      }>('/api/v1/subcontract/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'subcontract'] });

  const addSub = useMutation({
    mutationFn: () => apiRequest('/api/v1/subcontract/subcontractors', { method: 'POST', context: ctx, body: { company_name: subName, trade, contract_value: Number(subVal), retention_pct: Number(retPct) } }),
    onSuccess: () => { setSubName(''); inv(); },
  });

  const addRa = useMutation({
    mutationFn: () => apiRequest('/api/v1/subcontract/ra-bills', { method: 'POST', context: ctx, body: { subcontractor_id: Number(raSub), site_name: raSite, work_certified_amount: Number(raAmt) } }),
    onSuccess: () => { setRaSite(''); inv(); },
  });

  const moveRa = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'certified' | 'paid' }) =>
      apiRequest(`/api/v1/subcontract/ra-bills/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addEq = useMutation({
    mutationFn: () => apiRequest('/api/v1/subcontract/equipment', { method: 'POST', context: ctx, body: { site_name: eqSite, equipment_name: eqName, operator_name: eqOp, hours_used: Number(eqHrs), hourly_rate: Number(eqRate) } }),
    onSuccess: () => { setEqName(''); setEqOp(''); inv(); },
  });

  const releaseEq = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/subcontract/equipment/${id}/release`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const releaseRet = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/subcontract/ra-bills/${id}/release-retention`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const toggleSub = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/subcontract/subcontractors/${id}/status`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addMuster = useMutation({
    mutationFn: () => apiRequest('/api/v1/subcontract/muster-rolls', { method: 'POST', context: ctx, body: { subcontractor_id: Number(mSub), site_name: mSite, skilled_workers: Number(mSkilled), unskilled_workers: Number(mUnskilled), daily_wage_total: Number(mWage) } }),
    onSuccess: () => { setMSite(''); inv(); },
  });

  const subs = q.data?.subcontractors ?? [];
  const bills = q.data?.ra_bills ?? [];
  const equip = q.data?.equipment_logs ?? [];
  const muster = q.data?.muster_rolls ?? [];
  const k = q.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Subcontractors, RA Progress Billing, Retention & Heavy Equipment</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Manage trade subcontractors, Running Account (RA) progress certificates with automatic retention holdbacks, and heavy machinery site logs.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`subcontract-${tab}.csv`, tab === 'subs' ? subs : tab === 'rabills' ? bills : equip)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Subcontractors</div><div className="kpi-value">{k?.active_subcontractors ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Pending RA Net Payable</div><div className="kpi-value">${(k?.pending_ra_payable ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Retention Money Held</div><div className="kpi-value">${(k?.total_retention_held ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Heavy Equipment Cost</div><div className="kpi-value">${(k?.equipment_cost ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'rabills' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('rabills')}>RA Progress Bills ({bills.length})</button>
        <button className={`btn ${tab === 'subs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('subs')}>Trade Subcontractors ({subs.length})</button>
        <button className={`btn ${tab === 'equipment' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('equipment')}>Heavy Equipment Log ({equip.length})</button>
        <button className={`btn ${tab === 'muster' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('muster')}>Labor Muster Roll ({muster.length})</button>
      </div>

      {tab === 'rabills' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Running Account (RA) Progress Billing & Automatic Retention</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (raSub) addRa.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={raSub} onChange={(e) => setRaSub(e.target.value)} required>
              <option value="">Select Subcontractor...</option>
              {subs.map((s) => <option key={s.id} value={s.id}>{s.sub_code} — {s.company_name} ({s.retention_pct}% ret.)</option>)}
            </select>
            <input className="input" placeholder="Construction Site Name" value={raSite} onChange={(e) => setRaSite(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Certified Gross Amount ($)" value={raAmt} onChange={(e) => setRaAmt(e.target.value)} required />
            <button className="btn btn-teal" type="submit" disabled={!raSub}>Submit RA Bill</button>
          </form>
          <table className="table">
            <thead><tr><th>RA #</th><th>Subcontractor</th><th>Site</th><th>Gross Certified</th><th>Retention Held</th><th>Net Payable</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {bills.map((b) => (
                <tr key={b.id}>
                  <td><code>{b.ra_number}</code></td>
                  <td><strong>{b.subcontractor_name}</strong> ({b.trade})</td>
                  <td>{b.site_name}</td>
                  <td>${Number(b.work_certified_amount).toLocaleString()}</td>
                  <td style={{ color: 'var(--amber-700)' }}>-${Number(b.retention_held).toLocaleString()}</td>
                  <td><strong>${Number(b.net_payable).toLocaleString()}</strong></td>
                  <td><span className={`badge ${b.status === 'paid' ? 'badge-active' : 'badge-warn'}`}>{b.status}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 5 }}>
                      {b.status !== 'paid' && (
                        <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => moveRa.mutate({ id: b.id, status: b.status === 'submitted' ? 'certified' : 'paid' })}>
                          {b.status === 'submitted' ? 'Certify QS' : 'Mark Paid'}
                        </button>
                      )}
                      {b.status === 'paid' && !b.retention_released && (
                        <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => releaseRet.mutate(b.id)}>Release Ret.</button>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'subs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Trade Subcontractors & Retention Terms</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSub.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Subcontractor Company" value={subName} onChange={(e) => setSubName(e.target.value)} required />
            <select className="select" value={trade} onChange={(e) => setTrade(e.target.value as 'civil' | 'electrical' | 'plumbing' | 'hvac' | 'steel' | 'finishing')}>
              <option value="civil">Civil & Concrete</option><option value="steel">Structural Steel</option><option value="electrical">Electrical</option><option value="plumbing">Plumbing</option><option value="hvac">HVAC / MEP</option><option value="finishing">Interior Finishing</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Contract $" value={subVal} onChange={(e) => setSubVal(e.target.value)} required />
              <input className="input" style={{ width: 90 }} type="number" step="0.5" placeholder="Ret %" value={retPct} onChange={(e) => setRetPct(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit">Add Subcontractor</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Company</th><th>Trade</th><th>Contract Value</th><th>Retention %</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {subs.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.sub_code}</code></td><td><strong>{s.company_name}</strong></td><td>{s.trade}</td><td>${Number(s.contract_value).toLocaleString()}</td><td><strong>{s.retention_pct}%</strong></td>
                  <td><span className={`badge ${s.status === 'active' ? 'badge-active' : 'badge-danger'}`}>{s.status}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => toggleSub.mutate(s.id)}>{s.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'equipment' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Heavy Machinery & Site Equipment Logbook</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEq.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Site Name" value={eqSite} onChange={(e) => setEqSite(e.target.value)} required />
            <input className="input" placeholder="Equipment (e.g. Tower Crane TC-80)" value={eqName} onChange={(e) => setEqName(e.target.value)} required />
            <input className="input" placeholder="Operator Name" value={eqOp} onChange={(e) => setEqOp(e.target.value)} required />
            <input className="input" type="number" step="0.5" placeholder="Hours" value={eqHrs} onChange={(e) => setEqHrs(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Rate $/hr" value={eqRate} onChange={(e) => setEqRate(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Log Machine Hours</button>
          </form>
          <table className="table">
            <thead><tr><th>Site</th><th>Equipment</th><th>Operator</th><th>Hours</th><th>Total Cost</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {equip.map((e) => (
                <tr key={e.id}>
                  <td>{e.site_name}</td><td><strong>{e.equipment_name}</strong></td><td>{e.operator_name}</td><td>{e.hours_used} hrs</td><td><strong>${Number(e.total_cost).toLocaleString()}</strong></td>
                  <td><span className={`badge ${e.status === 'active' ? 'badge-active' : 'badge-muted'}`}>{e.status}</span></td>
                  <td>{e.status === 'active' && <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => releaseEq.mutate(e.id)}>Release</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'muster' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Daily Site Labor Muster Roll & Wage Sheet</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (mSub) addMuster.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={mSub} onChange={(e) => setMSub(e.target.value)} required>
              <option value="">Select Subcontractor...</option>
              {subs.map((s) => <option key={s.id} value={s.id}>{s.sub_code} — {s.company_name}</option>)}
            </select>
            <input className="input" placeholder="Site Name" value={mSite} onChange={(e) => setMSite(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="Skilled" value={mSkilled} onChange={(e) => setMSkilled(e.target.value)} required />
              <input className="input" type="number" placeholder="Unskilled" value={mUnskilled} onChange={(e) => setMUnskilled(e.target.value)} required />
              <input className="input" type="number" step="0.01" placeholder="Wages $" value={mWage} onChange={(e) => setMWage(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!mSub}>Log Muster Roll</button>
          </form>
          <table className="table">
            <thead><tr><th>Date</th><th>Subcontractor</th><th>Site</th><th>Skilled</th><th>Unskilled</th><th>Daily Wage Total</th></tr></thead>
            <tbody>
              {muster.map((m) => (
                <tr key={m.id}>
                  <td>{m.work_date}</td><td><strong>{m.subcontractor_name}</strong> ({m.trade})</td><td>{m.site_name}</td>
                  <td>{m.skilled_workers}</td><td>{m.unskilled_workers}</td><td><strong>${Number(m.daily_wage_total).toLocaleString()}</strong></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
