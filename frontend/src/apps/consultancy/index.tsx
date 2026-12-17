import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function ConsultancyApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'engagements' | 'consultants' | 'milestones' | 'proposals' | 'disbursements'>('engagements');

  // Engagement form
  const [eClient, setEClient] = useState('');
  const [eTitle, setETitle] = useState('');
  const [ePractice, setEPractice] = useState('Strategy & Ops');
  const [eModel, setEModel] = useState<'fixed_fee' | 'time_and_materials' | 'retainer' | 'success_fee'>('fixed_fee');
  const [ePartner, setEPartner] = useState('');
  const [eVal, setEVal] = useState('250000');

  // Consultant form
  const [cName, setCName] = useState('');
  const [cGrade, setCGrade] = useState('Senior Consultant');
  const [cPractice, setCPractice] = useState('Strategy & Ops');
  const [cRate, setCRate] = useState('225');
  const [cAlloc, setCAlloc] = useState('32');

  // Milestone form
  const [mEng, setMEng] = useState('');
  const [mTitle, setMTitle] = useState('');
  const [mFee, setMFee] = useState('75000');
  const [mDate, setMDate] = useState('');

  // Proposal form
  const [pClient, setPClient] = useState('');
  const [pTitle, setPTitle] = useState('');
  const [pFee, setPFee] = useState('180000');
  const [pProb, setPProb] = useState('65');

  // Disbursement form
  const [dEng, setDEng] = useState('');
  const [dCons, setDCons] = useState('');
  const [dCat, setDCat] = useState('Client Travel');
  const [dAmt, setDAmt] = useState('1250');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'consultancy'],
    queryFn: () =>
      apiRequest<{
        engagements: Array<{ id: number; sow_code: string; client_name: string; title: string; practice_area: string; billing_model: string; partner_lead: string; contract_value: string; billed_amount: string; status: string }>;
        consultants: Array<{ id: number; consultant_name: string; grade: string; practice_area: string; hourly_bill_rate: string; weekly_capacity_hrs: string; allocated_hrs: string; status: string }>;
        milestones: Array<{ id: number; sow_code: string; client_name: string; deliverable_title: string; milestone_fee: string; due_date: string; status: string }>;
        proposals: Array<{ id: number; proposal_code: string; client_name: string; title: string; practice_area: string; estimated_fee: string; win_probability_pct: number; status: string }>;
        disbursements: Array<{ id: number; sow_code: string; client_name: string; consultant_name: string; category: string; amount: string; status: string }>;
        kpis: { active_engagements: number; avg_utilization_pct: number; bench_count: number; weighted_pipeline: number; total_sow_value: number };
      }>('/api/v1/consultancy/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'consultancy'] });

  const addEng = useMutation({
    mutationFn: () => apiRequest('/api/v1/consultancy/engagements', { method: 'POST', context: ctx, body: { client_name: eClient, title: eTitle, practice_area: ePractice, billing_model: eModel, partner_lead: ePartner, contract_value: Number(eVal) } }),
    onSuccess: () => { setEClient(''); setETitle(''); setEPartner(''); inv(); },
  });

  const addCons = useMutation({
    mutationFn: () => apiRequest('/api/v1/consultancy/consultants', { method: 'POST', context: ctx, body: { consultant_name: cName, grade: cGrade, practice_area: cPractice, hourly_bill_rate: Number(cRate), allocated_hrs: Number(cAlloc) } }),
    onSuccess: () => { setCName(''); inv(); },
  });

  const setAlloc = useMutation({
    mutationFn: ({ id, allocated_hrs }: { id: number; allocated_hrs: number }) => apiRequest(`/api/v1/consultancy/consultants/${id}/allocation`, { method: 'POST', context: ctx, body: { allocated_hrs } }),
    onSuccess: inv,
  });

  const addMs = useMutation({
    mutationFn: () => apiRequest('/api/v1/consultancy/milestones', { method: 'POST', context: ctx, body: { engagement_id: Number(mEng), deliverable_title: mTitle, milestone_fee: Number(mFee), due_date: mDate || undefined } }),
    onSuccess: () => { setMTitle(''); inv(); },
  });

  const moveMs = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/consultancy/milestones/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addProp = useMutation({
    mutationFn: () => apiRequest('/api/v1/consultancy/proposals', { method: 'POST', context: ctx, body: { client_name: pClient, title: pTitle, estimated_fee: Number(pFee), win_probability_pct: Number(pProb) } }),
    onSuccess: () => { setPClient(''); setPTitle(''); inv(); },
  });

  const moveProp = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/consultancy/proposals/${id}/decide`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addDisb = useMutation({
    mutationFn: () => apiRequest('/api/v1/consultancy/disbursements', { method: 'POST', context: ctx, body: { engagement_id: Number(dEng), consultant_name: dCons, category: dCat, amount: Number(dAmt) } }),
    onSuccess: () => { setDCons(''); inv(); },
  });

  const invDisb = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/consultancy/disbursements/${id}/invoice`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const engagements = q.data?.engagements ?? [];
  const consultants = q.data?.consultants ?? [];
  const milestones = q.data?.milestones ?? [];
  const proposals = q.data?.proposals ?? [];
  const disbursements = q.data?.disbursements ?? [];
  const k = q.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Consultancy & Professional Services Automation (PSA)</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Manage client SOW engagements, consultant billable utilization & bench, milestone sign-offs, RFP proposals, and recoverable disbursements.
          </p>
        </div>
        <button
          className="btn btn-outline"
          onClick={() => exportToCsv(`consultancy-${tab}.csv`, tab === 'engagements' ? engagements : tab === 'consultants' ? consultants : tab === 'milestones' ? milestones : tab === 'proposals' ? proposals : disbursements)}
        >
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active SOW Engagements</div><div className="kpi-value">{k?.active_engagements ?? 0}</div><div className="kpi-sub">Total SOW: ${(k?.total_sow_value ?? 0).toLocaleString()}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Billable Utilization</div><div className="kpi-value">{k?.avg_utilization_pct ?? 0}%</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Consultants On Bench</div><div className="kpi-value">{k?.bench_count ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Weighted RFP Pipeline</div><div className="kpi-value">${(k?.weighted_pipeline ?? 0).toLocaleString()}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'engagements' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('engagements')}>Engagements & SOWs ({engagements.length})</button>
        <button className={`btn ${tab === 'consultants' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('consultants')}>Utilization & Bench ({consultants.length})</button>
        <button className={`btn ${tab === 'milestones' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('milestones')}>Deliverables & Sign-Off ({milestones.length})</button>
        <button className={`btn ${tab === 'proposals' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('proposals')}>RFP Proposals ({proposals.length})</button>
        <button className={`btn ${tab === 'disbursements' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('disbursements')}>Client Disbursements ({disbursements.length})</button>
      </div>

      {tab === 'engagements' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Client Engagements & Statements of Work (SOW)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEng.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Organization" value={eClient} onChange={(e) => setEClient(e.target.value)} required />
            <input className="input" placeholder="Engagement Title" value={eTitle} onChange={(e) => setETitle(e.target.value)} required />
            <input className="input" placeholder="Practice Area" value={ePractice} onChange={(e) => setEPractice(e.target.value)} />
            <select className="select" value={eModel} onChange={(e) => setEModel(e.target.value as 'fixed_fee' | 'time_and_materials' | 'retainer' | 'success_fee')}>
              <option value="fixed_fee">Fixed Fee</option><option value="time_and_materials">Time & Materials</option><option value="retainer">Monthly Retainer</option><option value="success_fee">Success Fee</option>
            </select>
            <input className="input" placeholder="Partner-in-Charge" value={ePartner} onChange={(e) => setEPartner(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="SOW Value $" value={eVal} onChange={(e) => setEVal(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Create SOW</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>SOW #</th><th>Client & Engagement</th><th>Model / Partner</th><th>Contract Value</th><th>Billed</th><th>Status</th></tr></thead>
            <tbody>
              {engagements.map((e) => (
                <tr key={e.id}>
                  <td><code>{e.sow_code}</code></td>
                  <td><strong>{e.title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{e.client_name} • {e.practice_area}</div></td>
                  <td>{e.billing_model} • {e.partner_lead}</td>
                  <td><strong>${Number(e.contract_value).toLocaleString()}</strong></td>
                  <td>${Number(e.billed_amount).toLocaleString()}</td>
                  <td><span className="badge badge-active">{e.status}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'consultants' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Consultant Bench, Capacity & Billable Utilization</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCons.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Consultant Name" value={cName} onChange={(e) => setCName(e.target.value)} required />
            <select className="select" value={cGrade} onChange={(e) => setCGrade(e.target.value)}>
              <option>Partner</option><option>Principal</option><option>Manager</option><option>Senior Consultant</option><option>Analyst</option>
            </select>
            <input className="input" placeholder="Practice Area" value={cPractice} onChange={(e) => setCPractice(e.target.value)} />
            <input className="input" type="number" step="1" placeholder="Bill Rate $/hr" value={cRate} onChange={(e) => setCRate(e.target.value)} required />
            <input className="input" type="number" step="1" placeholder="Allocated Hrs/wk" value={cAlloc} onChange={(e) => setCAlloc(e.target.value)} />
            <button className="btn btn-teal" type="submit">Add Consultant</button>
          </form>
          <table className="table">
            <thead><tr><th>Consultant</th><th>Grade & Practice</th><th>Bill Rate</th><th>Utilization</th><th>Status</th><th>Allocate</th></tr></thead>
            <tbody>
              {consultants.map((c) => {
                const util = Math.round((Number(c.allocated_hrs) / Math.max(1, Number(c.weekly_capacity_hrs))) * 100);
                return (
                  <tr key={c.id}>
                    <td><strong>{c.consultant_name}</strong></td>
                    <td>{c.grade} • {c.practice_area}</td>
                    <td>${Number(c.hourly_bill_rate).toFixed(0)}/hr</td>
                    <td><strong>{Number(c.allocated_hrs)} / {Number(c.weekly_capacity_hrs)}h ({util}%)</strong></td>
                    <td><span className={`badge ${c.status === 'on_bench' ? 'badge-warn' : c.status === 'overbooked' ? 'badge-danger' : 'badge-active'}`}>{c.status}</span></td>
                    <td>
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-teal" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => setAlloc.mutate({ id: c.id, allocated_hrs: Number(c.allocated_hrs) + 8 })}>+8h</button>
                        <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => setAlloc.mutate({ id: c.id, allocated_hrs: 0 })}>Bench</button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'milestones' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Advisory Deliverables & Sign-Off Milestones (Auto-Updates Billed SOW)</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (mEng) addMs.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={mEng} onChange={(e) => setMEng(e.target.value)} required>
              <option value="">Select SOW Engagement...</option>
              {engagements.map((e) => <option key={e.id} value={e.id}>{e.sow_code} — {e.client_name}</option>)}
            </select>
            <input className="input" placeholder="Deliverable Title" value={mTitle} onChange={(e) => setMTitle(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Fee $" value={mFee} onChange={(e) => setMFee(e.target.value)} required />
              <input className="input" type="date" value={mDate} onChange={(e) => setMDate(e.target.value)} />
              <button className="btn btn-teal" type="submit" disabled={!mEng}>Add</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>SOW</th><th>Deliverable</th><th>Due</th><th>Milestone Fee</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {milestones.map((m) => (
                <tr key={m.id}>
                  <td><code>{m.sow_code}</code></td>
                  <td><strong>{m.deliverable_title}</strong> ({m.client_name})</td>
                  <td>{m.due_date}</td><td><strong>${Number(m.milestone_fee).toLocaleString()}</strong></td>
                  <td><span className={`badge ${m.status === 'billed' ? 'badge-active' : 'badge-warn'}`}>{m.status}</span></td>
                  <td>
                    {m.status !== 'billed' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveMs.mutate({ id: m.id, status: m.status === 'client_review' ? 'signed_off' : 'billed' })}>
                        {m.status === 'client_review' ? 'Client Sign-Off' : 'Bill Milestone'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'proposals' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>RFP Proposals & Weighted Win Pipeline</h3>
          <form onSubmit={(e) => { e.preventDefault(); addProp.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Prospect Client" value={pClient} onChange={(e) => setPClient(e.target.value)} required />
            <input className="input" placeholder="Proposal / RFP Title" value={pTitle} onChange={(e) => setPTitle(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Est. Fee $" value={pFee} onChange={(e) => setPFee(e.target.value)} required />
              <input className="input" style={{ width: 85 }} type="number" min="0" max="100" placeholder="Win %" value={pProb} onChange={(e) => setPProb(e.target.value)} />
              <button className="btn btn-teal" type="submit">Submit RFP</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>RFP #</th><th>Client & Proposal</th><th>Est. Fee</th><th>Win %</th><th>Status</th><th>Decision</th></tr></thead>
            <tbody>
              {proposals.map((p) => (
                <tr key={p.id}>
                  <td><code>{p.proposal_code}</code></td>
                  <td><strong>{p.title}</strong> ({p.client_name})</td>
                  <td><strong>${Number(p.estimated_fee).toLocaleString()}</strong></td>
                  <td>{p.win_probability_pct}%</td>
                  <td><span className={`badge ${p.status === 'won' ? 'badge-active' : p.status === 'lost' ? 'badge-danger' : 'badge-warn'}`}>{p.status}</span></td>
                  <td>
                    {p.status !== 'won' && p.status !== 'lost' && (
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-teal" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => moveProp.mutate({ id: p.id, status: 'won' })}>Won</button>
                        <button className="btn btn-danger" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => moveProp.mutate({ id: p.id, status: 'lost' })}>Lost</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'disbursements' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Recoverable Client Disbursements & Travel Expenses</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (dEng) addDisb.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={dEng} onChange={(e) => setDEng(e.target.value)} required>
              <option value="">Select SOW Engagement...</option>
              {engagements.map((e) => <option key={e.id} value={e.id}>{e.sow_code} — {e.client_name}</option>)}
            </select>
            <input className="input" placeholder="Consultant Name" value={dCons} onChange={(e) => setDCons(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Category" value={dCat} onChange={(e) => setDCat(e.target.value)} />
              <input className="input" type="number" step="0.01" placeholder="Amount $" value={dAmt} onChange={(e) => setDAmt(e.target.value)} required />
              <button className="btn btn-teal" type="submit" disabled={!dEng}>Log</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>SOW</th><th>Consultant</th><th>Category</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {disbursements.map((d) => (
                <tr key={d.id}>
                  <td><code>{d.sow_code}</code></td><td><strong>{d.consultant_name}</strong> ({d.client_name})</td><td>{d.category}</td>
                  <td><strong>${Number(d.amount).toLocaleString()}</strong></td>
                  <td><span className={`badge ${d.status === 'invoiced' ? 'badge-active' : 'badge-warn'}`}>{d.status}</span></td>
                  <td>{d.status !== 'invoiced' && <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => invDisb.mutate(d.id)}>Invoice Client</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
