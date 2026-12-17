import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function ConstructionApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'sites' | 'boq' | 'dpr' | 'rfis' | 'vos' | 'materials' | 'snags'>('sites');

  const [projName, setProjName] = useState('');
  const [client, setClient] = useState('');
  const [loc, setLoc] = useState('');
  const [contractVal, setContractVal] = useState('2500000');

  const [boqSite, setBoqSite] = useState('');
  const [boqDesc, setBoqDesc] = useState('');
  const [boqUnit, setBoqUnit] = useState('m3');
  const [boqQty, setBoqQty] = useState('500');
  const [boqRate, setBoqRate] = useState('145');

  const [dprSite, setDprSite] = useState('');
  const [dprSup, setDprSup] = useState('');
  const [dprCrew, setDprCrew] = useState('42');
  const [dprWeather, setDprWeather] = useState('Clear 28°C');
  const [dprSummary, setDprSummary] = useState('');

  const [rfiSite, setRfiSite] = useState('');
  const [rfiSubj, setRfiSubj] = useState('');
  const [rfiDisc, setRfiDisc] = useState<'structural' | 'architectural' | 'mep' | 'civil'>('structural');

  const [voSite, setVoSite] = useState('');
  const [voTitle, setVoTitle] = useState('');
  const [voCost, setVoCost] = useState('45000');
  const [voDays, setVoDays] = useState('7');

  const [mrSite, setMrSite] = useState('');
  const [mrName, setMrName] = useState('');
  const [mrQty, setMrQty] = useState('25');
  const [mrUnit, setMrUnit] = useState('MT');

  const [snagSite, setSnagSite] = useState('');
  const [snagZone, setSnagZone] = useState('');
  const [snagDefect, setSnagDefect] = useState('');
  const [snagTrade, setSnagTrade] = useState('civil');
  const [snagSev, setSnagSev] = useState<'minor' | 'major' | 'critical'>('major');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'construction'],
    queryFn: () =>
      apiRequest<{
        sites: Array<{ id: number; site_code: string; project_name: string; client_name: string; location: string; contract_value: string; completion_pct: number; status: string }>;
        boq: Array<{ id: number; site_code: string; item_code: string; description: string; unit: string; estimated_qty: string; actual_qty: string; unit_rate: string; estimated_total: string; actual_total: string }>;
        daily_logs: Array<{ id: number; site_code: string; log_date: string; supervisor: string; manpower_count: number; weather: string; work_summary: string }>;
        rfis: Array<{ id: number; rfi_number: string; site_code: string | null; subject: string; discipline: string; priority: string; response_text: string | null; status: string }>;
        variation_orders: Array<{ id: number; vo_number: string; site_code: string; title: string; cost_impact: string; schedule_days_impact: number; status: string }>;
        material_requests: Array<{ id: number; req_number: string; site_code: string; material_name: string; qty: string; unit: string; status: string }>;
        snags: Array<{ id: number; snag_number: string; site_code: string; location_zone: string; defect_description: string; assigned_trade: string; severity: string; status: string }>;
        kpis: { active_sites: number; total_contract_value: number; boq_estimated: number; boq_actual: number; open_rfis: number; approved_vo_value: number; open_snags: number };
      }>('/api/v1/construction/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'construction'] });

  const addSite = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/sites', { method: 'POST', context: ctx, body: { project_name: projName, client_name: client, location: loc || 'Main Site', contract_value: Number(contractVal) } }),
    onSuccess: () => { setProjName(''); setClient(''); setLoc(''); inv(); },
  });

  const bumpProgress = useMutation({
    mutationFn: ({ id, completion_pct }: { id: number; completion_pct: number }) =>
      apiRequest(`/api/v1/construction/sites/${id}/progress`, { method: 'POST', context: ctx, body: { completion_pct } }),
    onSuccess: inv,
  });

  const addBoq = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/boq', { method: 'POST', context: ctx, body: { site_id: Number(boqSite), description: boqDesc, unit: boqUnit, estimated_qty: Number(boqQty), unit_rate: Number(boqRate) } }),
    onSuccess: () => { setBoqDesc(''); inv(); },
  });

  const logBoq = useMutation({
    mutationFn: ({ id, add_qty }: { id: number; add_qty: number }) =>
      apiRequest(`/api/v1/construction/boq/${id}/actual`, { method: 'POST', context: ctx, body: { add_qty } }),
    onSuccess: inv,
  });

  const addDpr = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/daily-logs', { method: 'POST', context: ctx, body: { site_id: Number(dprSite), supervisor: dprSup, manpower_count: Number(dprCrew), weather: dprWeather, work_summary: dprSummary } }),
    onSuccess: () => { setDprSummary(''); inv(); },
  });

  const addRfi = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/rfis', { method: 'POST', context: ctx, body: { site_id: rfiSite ? Number(rfiSite) : null, subject: rfiSubj, discipline: rfiDisc } }),
    onSuccess: () => { setRfiSubj(''); inv(); },
  });

  const answerRfi = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'answered' | 'closed' }) =>
      apiRequest(`/api/v1/construction/rfis/${id}/answer`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addVo = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/variation-orders', { method: 'POST', context: ctx, body: { site_id: Number(voSite), title: voTitle, cost_impact: Number(voCost), schedule_days_impact: Number(voDays) } }),
    onSuccess: () => { setVoTitle(''); inv(); },
  });

  const decideVo = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'approved' | 'rejected' }) =>
      apiRequest(`/api/v1/construction/variation-orders/${id}/decide`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addMr = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/material-requests', { method: 'POST', context: ctx, body: { site_id: Number(mrSite), material_name: mrName, qty: Number(mrQty), unit: mrUnit } }),
    onSuccess: () => { setMrName(''); inv(); },
  });

  const moveMr = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'dispatched' | 'delivered' }) =>
      apiRequest(`/api/v1/construction/material-requests/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addSnag = useMutation({
    mutationFn: () => apiRequest('/api/v1/construction/snags', { method: 'POST', context: ctx, body: { site_id: Number(snagSite), location_zone: snagZone, defect_description: snagDefect, assigned_trade: snagTrade, severity: snagSev } }),
    onSuccess: () => { setSnagZone(''); setSnagDefect(''); inv(); },
  });

  const moveSnag = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'rectified' | 'verified' }) =>
      apiRequest(`/api/v1/construction/snags/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const sites = q.data?.sites ?? [];
  const boq = q.data?.boq ?? [];
  const logs = q.data?.daily_logs ?? [];
  const rfis = q.data?.rfis ?? [];
  const vos = q.data?.variation_orders ?? [];
  const materials = q.data?.material_requests ?? [];
  const snags = q.data?.snags ?? [];
  const k = q.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Construction Operations, BOQ Costing, Site DPR & RFIs</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Manage construction project sites, Bill of Quantities (BOQ) estimated vs. executed actuals, Daily Progress Reports, and Engineering RFIs.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`construction-${tab}.csv`, tab === 'sites' ? sites : tab === 'boq' ? boq : tab === 'dpr' ? logs : rfis)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Construction Sites</div><div className="kpi-value">{k?.active_sites ?? 0}</div><div className="kpi-sub">Contract Value: ${(k?.total_contract_value ?? 0).toLocaleString()}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">BOQ Estimated Value</div><div className="kpi-value">${(k?.boq_estimated ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">BOQ Executed Actuals</div><div className="kpi-value">${(k?.boq_actual ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Open Engineering RFIs</div><div className="kpi-value">{k?.open_rfis ?? 0}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'sites' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('sites')}>Project Sites ({sites.length})</button>
        <button className={`btn ${tab === 'boq' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('boq')}>BOQ & Estimation ({boq.length})</button>
        <button className={`btn ${tab === 'dpr' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('dpr')}>Site Daily Logs / DPR ({logs.length})</button>
        <button className={`btn ${tab === 'rfis' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('rfis')}>Engineering RFIs ({rfis.length})</button>
        <button className={`btn ${tab === 'vos' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('vos')}>Variation Orders ({vos.length})</button>
        <button className={`btn ${tab === 'materials' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('materials')}>Site Materials ({materials.length})</button>
        <button className={`btn ${tab === 'snags' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('snags')}>Handover Snag List ({snags.length})</button>
      </div>

      {tab === 'sites' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Construction Sites & Physical Progress</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSite.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Project / Site Name" value={projName} onChange={(e) => setProjName(e.target.value)} required />
            <input className="input" placeholder="Client / Developer" value={client} onChange={(e) => setClient(e.target.value)} required />
            <input className="input" placeholder="Location" value={loc} onChange={(e) => setLoc(e.target.value)} />
            <input className="input" type="number" step="0.01" placeholder="Contract Value ($)" value={contractVal} onChange={(e) => setContractVal(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Register Site</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Project Site</th><th>Client</th><th>Contract Value</th><th>Completion</th><th>Action</th></tr></thead>
            <tbody>
              {sites.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.site_code}</code></td>
                  <td><strong>{s.project_name}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{s.location}</div></td>
                  <td>{s.client_name}</td>
                  <td>${Number(s.contract_value).toLocaleString()}</td>
                  <td><strong>{s.completion_pct}%</strong> <span className={`badge ${s.status === 'completed' ? 'badge-active' : 'badge-warn'}`}>{s.status}</span></td>
                  <td>
                    {s.completion_pct < 100 && (
                      <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => bumpProgress.mutate({ id: s.id, completion_pct: Math.min(100, s.completion_pct + 10) })}>
                        +10% Progress
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'boq' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Bill of Quantities (BOQ) — Estimate vs. Actual Execution</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (boqSite) addBoq.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={boqSite} onChange={(e) => setBoqSite(e.target.value)} required>
              <option value="">Select Construction Site...</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="BOQ Item (e.g. M30 Ready-Mix Concrete)" value={boqDesc} onChange={(e) => setBoqDesc(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={boqUnit} onChange={(e) => setBoqUnit(e.target.value)}>
                <option value="m3">m³</option><option value="MT">MT</option><option value="sqft">sq.ft</option><option value="nos">Nos</option><option value="ls">Lump Sum</option>
              </select>
              <input className="input" type="number" step="0.01" placeholder="Est Qty" value={boqQty} onChange={(e) => setBoqQty(e.target.value)} required />
              <input className="input" type="number" step="0.01" placeholder="Rate $" value={boqRate} onChange={(e) => setBoqRate(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!boqSite}>Add BOQ Line</button>
          </form>
          <table className="table">
            <thead><tr><th>BOQ #</th><th>Site</th><th>Description</th><th>Est. Qty / Total</th><th>Actual Qty / Total</th><th>Log Work</th></tr></thead>
            <tbody>
              {boq.map((b) => (
                <tr key={b.id}>
                  <td><code>{b.item_code}</code></td>
                  <td><code>{b.site_code}</code></td>
                  <td><strong>{b.description}</strong> (${Number(b.unit_rate).toFixed(2)}/{b.unit})</td>
                  <td>{Number(b.estimated_qty)} {b.unit} • <strong>${Number(b.estimated_total).toLocaleString()}</strong></td>
                  <td>{Number(b.actual_qty)} {b.unit} • <strong>${Number(b.actual_total).toLocaleString()}</strong></td>
                  <td>
                    <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => logBoq.mutate({ id: b.id, add_qty: Math.max(1, Math.round(Number(b.estimated_qty) * 0.1)) })}>
                      +10% Executed
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'dpr' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Site Daily Progress Reports (DPR)</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (dprSite) addDpr.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={dprSite} onChange={(e) => setDprSite(e.target.value)} required>
              <option value="">Select Site...</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="Site Engineer / Supervisor" value={dprSup} onChange={(e) => setDprSup(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="Crew #" value={dprCrew} onChange={(e) => setDprCrew(e.target.value)} required />
              <input className="input" placeholder="Weather" value={dprWeather} onChange={(e) => setDprWeather(e.target.value)} />
            </div>
            <input className="input" style={{ gridColumn: 'span 2' }} placeholder="Daily work completed & site hindrance notes..." value={dprSummary} onChange={(e) => setDprSummary(e.target.value)} required />
            <button className="btn btn-teal" type="submit" disabled={!dprSite}>Submit DPR</button>
          </form>
          <table className="table">
            <thead><tr><th>Date</th><th>Site</th><th>Supervisor</th><th>Manpower</th><th>Weather</th><th>Work Summary</th></tr></thead>
            <tbody>
              {logs.map((l) => (
                <tr key={l.id}>
                  <td>{l.log_date}</td><td><code>{l.site_code}</code></td><td><strong>{l.supervisor}</strong></td><td>{l.manpower_count} crew</td><td>{l.weather}</td><td>{l.work_summary}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'rfis' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Engineering Request for Information (RFI)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRfi.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={rfiSite} onChange={(e) => setRfiSite(e.target.value)}>
              <option value="">General / All Sites</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="RFI Subject (e.g. Slab Rebar Spacing Grid B4)" value={rfiSubj} onChange={(e) => setRfiSubj(e.target.value)} required />
            <select className="select" value={rfiDisc} onChange={(e) => setRfiDisc(e.target.value as 'structural' | 'architectural' | 'mep' | 'civil')}>
              <option value="structural">Structural</option><option value="architectural">Architectural</option><option value="mep">MEP</option><option value="civil">Civil</option>
            </select>
            <button className="btn btn-teal" type="submit">Raise RFI</button>
          </form>
          <table className="table">
            <thead><tr><th>RFI #</th><th>Discipline</th><th>Subject</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {rfis.map((r) => (
                <tr key={r.id}>
                  <td><code>{r.rfi_number}</code></td>
                  <td><span className="badge badge-muted">{r.discipline}</span></td>
                  <td><strong>{r.subject}</strong>{r.response_text && <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{r.response_text}</div>}</td>
                  <td><span className={`badge ${r.status === 'closed' ? 'badge-active' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>
                    {r.status !== 'closed' && (
                      <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => answerRfi.mutate({ id: r.id, status: r.status === 'open' ? 'answered' : 'closed' })}>
                        {r.status === 'open' ? 'Answer RFI' : 'Close RFI'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'vos' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Variation Orders / Contract Change Orders (Auto-Adjusts Site Contract Value)</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (voSite) addVo.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={voSite} onChange={(e) => setVoSite(e.target.value)} required>
              <option value="">Select Site...</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="Scope Change Title" value={voTitle} onChange={(e) => setVoTitle(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Cost Impact $" value={voCost} onChange={(e) => setVoCost(e.target.value)} required />
              <input className="input" style={{ width: 90 }} type="number" placeholder="+Days" value={voDays} onChange={(e) => setVoDays(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!voSite}>Propose Variation Order</button>
          </form>
          <table className="table">
            <thead><tr><th>VO #</th><th>Site</th><th>Title</th><th>Cost Impact</th><th>Schedule</th><th>Status</th><th>Decision</th></tr></thead>
            <tbody>
              {vos.map((v) => (
                <tr key={v.id}>
                  <td><code>{v.vo_number}</code></td><td><code>{v.site_code}</code></td><td><strong>{v.title}</strong></td>
                  <td><strong>${Number(v.cost_impact).toLocaleString()}</strong></td><td>+{v.schedule_days_impact} days</td>
                  <td><span className={`badge ${v.status === 'approved' ? 'badge-active' : v.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{v.status}</span></td>
                  <td>
                    {v.status === 'proposed' && (
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => decideVo.mutate({ id: v.id, status: 'approved' })}>Approve</button>
                        <button className="btn btn-danger" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => decideVo.mutate({ id: v.id, status: 'rejected' })}>Reject</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'materials' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Site Material Requisitions & Delivery</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (mrSite) addMr.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={mrSite} onChange={(e) => setMrSite(e.target.value)} required>
              <option value="">Select Site...</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="Material (e.g. OPC 53 Cement)" value={mrName} onChange={(e) => setMrName(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.1" value={mrQty} onChange={(e) => setMrQty(e.target.value)} required />
              <input className="input" style={{ width: 80 }} value={mrUnit} onChange={(e) => setMrUnit(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!mrSite}>Request Material</button>
          </form>
          <table className="table">
            <thead><tr><th>MR #</th><th>Site</th><th>Material</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {materials.map((m) => (
                <tr key={m.id}>
                  <td><code>{m.req_number}</code></td><td><code>{m.site_code}</code></td><td><strong>{m.material_name}</strong></td>
                  <td>{m.qty} {m.unit}</td>
                  <td><span className={`badge ${m.status === 'delivered' ? 'badge-active' : 'badge-warn'}`}>{m.status}</span></td>
                  <td>
                    {m.status !== 'delivered' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveMr.mutate({ id: m.id, status: m.status === 'requested' ? 'dispatched' : 'delivered' })}>
                        {m.status === 'requested' ? 'Dispatch' : 'Confirm Delivery'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'snags' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Pre-Handover Snag / Punch List</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (snagSite) addSnag.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={snagSite} onChange={(e) => setSnagSite(e.target.value)} required>
              <option value="">Select Site...</option>
              {sites.map((s) => <option key={s.id} value={s.id}>{s.site_code} — {s.project_name}</option>)}
            </select>
            <input className="input" placeholder="Floor / Zone (e.g. Level 5 Lobby)" value={snagZone} onChange={(e) => setSnagZone(e.target.value)} required />
            <input className="input" placeholder="Defect Description" value={snagDefect} onChange={(e) => setSnagDefect(e.target.value)} required />
            <input className="input" placeholder="Assigned Trade" value={snagTrade} onChange={(e) => setSnagTrade(e.target.value)} />
            <select className="select" value={snagSev} onChange={(e) => setSnagSev(e.target.value as 'minor' | 'major' | 'critical')}>
              <option value="minor">Minor</option><option value="major">Major</option><option value="critical">Critical</option>
            </select>
            <button className="btn btn-teal" type="submit" disabled={!snagSite}>Log Snag</button>
          </form>
          <table className="table">
            <thead><tr><th>Snag #</th><th>Zone</th><th>Defect</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {snags.map((sn) => (
                <tr key={sn.id}>
                  <td><code>{sn.snag_number}</code></td><td>{sn.location_zone}</td><td><strong>{sn.defect_description}</strong> ({sn.assigned_trade})</td>
                  <td><span className={`badge ${sn.severity === 'critical' ? 'badge-danger' : 'badge-warn'}`}>{sn.severity}</span></td>
                  <td><span className={`badge ${sn.status === 'verified' ? 'badge-active' : 'badge-warn'}`}>{sn.status}</span></td>
                  <td>
                    {sn.status !== 'verified' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveSnag.mutate({ id: sn.id, status: sn.status === 'open' ? 'rectified' : 'verified' })}>
                        {sn.status === 'open' ? 'Mark Rectified' : 'Verify & Close'}
                      </button>
                    )}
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
