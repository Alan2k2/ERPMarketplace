import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

const STAGES = ['prepress', 'plate_ready', 'printing', 'finishing', 'qc_passed', 'dispatched'] as const;

export default function PrintingApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'jobs' | 'estimates' | 'proofs' | 'substrates' | 'presses' | 'dies' | 'colorqc'>('jobs');

  // Estimator form
  const [estCust, setEstCust] = useState('');
  const [estTitle, setEstTitle] = useState('');
  const [estMethod, setEstMethod] = useState<'offset' | 'digital' | 'flexo' | 'wide_format' | 'screen'>('offset');
  const [estQty, setEstQty] = useState('5000');
  const [estSub, setEstSub] = useState('300 GSM Art Card');
  const [estColor, setEstColor] = useState('4+4 CMYK');
  const [estFinish, setEstFinish] = useState('Matte Lamination + Die-Cut');
  const [estSetup, setEstSetup] = useState('350');
  const [estUnit, setEstUnit] = useState('0.18');
  const [estMargin, setEstMargin] = useState('30');

  // Substrate form
  const [subName, setSubName] = useState('');
  const [subCat, setSubCat] = useState<'paper' | 'ink' | 'plate' | 'vinyl' | 'foil'>('paper');
  const [subGsm, setSubGsm] = useState('300');
  const [subQty, setSubQty] = useState('10000');
  const [subReorder, setSubReorder] = useState('2500');
  const [subUnit, setSubUnit] = useState('sheets');

  // Press Fleet form
  const [prsName, setPrsName] = useState('');
  const [prsTech, setPrsTech] = useState<'offset' | 'digital' | 'flexo' | 'wide_format' | 'finishing'>('offset');
  const [prsSph, setPrsSph] = useState('15000');

  // Dies & Plates form
  const [dieName, setDieName] = useState('');
  const [dieType, setDieType] = useState<'die_cut' | 'ctp_plate' | 'flexo_cylinder' | 'emboss_block'>('die_cut');
  const [dieCust, setDieCust] = useState('');
  const [dieRack, setDieRack] = useState('Rack A-01');

  // Color QC form
  const [qcJob, setQcJob] = useState('');
  const [qcPantone, setQcPantone] = useState('Pantone 485 C (Boltoni Red)');
  const [qcDeltaE, setQcDeltaE] = useState('1.2');
  const [qcInspector, setQcInspector] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'printing'],
    queryFn: () =>
      apiRequest<{
        estimates: Array<{ id: number; quote_number: string; customer_name: string; job_title: string; print_method: string; quantity: number; substrate_spec: string; color_spec: string; finishing: string; quoted_price: string; status: string }>;
        jobs: Array<{ id: number; job_number: string; customer_name: string; job_title: string; press_machine: string; quantity: number; waste_sheets: number; color_spec: string; finishing: string; stage: string }>;
        proofs: Array<{ id: number; job_number: string; job_title: string; customer_name: string; artwork_version: string; color_profile: string; bleed_verified: boolean; status: string }>;
        substrates: Array<{ id: number; sku_code: string; name: string; category: string; gsm: number; stock_qty: string; reorder_level: string; unit: string }>;
        presses: Array<{ id: number; press_code: string; name: string; technology: string; max_sph: number; impressions_counter: number; status: string }>;
        dies_plates: Array<{ id: number; tool_code: string; name: string; tool_type: string; customer_name: string | null; shelf_location: string; usage_count: number; status: string }>;
        color_checks: Array<{ id: number; job_number: string; job_title: string; target_pantone: string; delta_e_value: string; inspector_name: string; result: string }>;
        kpis: { active_jobs: number; pending_proofs: number; quoted_pipeline: number; low_stock_substrates: number; running_presses: number; color_pass_rate: number };
      }>('/api/v1/printing/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'printing'] });

  const addEst = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/printing/estimates', {
        method: 'POST', context: ctx,
        body: {
          customer_name: estCust, job_title: estTitle, print_method: estMethod,
          quantity: Number(estQty), substrate_spec: estSub, color_spec: estColor, finishing: estFinish,
          setup_plate_cost: Number(estSetup), unit_run_cost: Number(estUnit), margin_pct: Number(estMargin),
        },
      }),
    onSuccess: () => { setEstCust(''); setEstTitle(''); inv(); },
  });

  const convertEst = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/printing/estimates/${id}/convert`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const advanceJob = useMutation({
    mutationFn: ({ id, stage, waste_sheets }: { id: number; stage: string; waste_sheets?: number }) =>
      apiRequest(`/api/v1/printing/jobs/${id}/stage`, { method: 'POST', context: ctx, body: { stage, waste_sheets } }),
    onSuccess: inv,
  });

  const moveProof = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'approved_for_press' | 'revision_requested' }) =>
      apiRequest(`/api/v1/printing/proofs/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addSub = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/printing/substrates', {
        method: 'POST', context: ctx,
        body: { name: subName, category: subCat, gsm: Number(subGsm), stock_qty: Number(subQty), reorder_level: Number(subReorder), unit: subUnit },
      }),
    onSuccess: () => { setSubName(''); inv(); },
  });

  const consumeSub = useMutation({
    mutationFn: ({ id, qty }: { id: number; qty: number }) =>
      apiRequest(`/api/v1/printing/substrates/${id}/consume`, { method: 'POST', context: ctx, body: { qty } }),
    onSuccess: inv,
  });

  const restockSub = useMutation({
    mutationFn: ({ id, qty }: { id: number; qty: number }) =>
      apiRequest(`/api/v1/printing/substrates/${id}/restock`, { method: 'POST', context: ctx, body: { qty } }),
    onSuccess: inv,
  });

  const addPress = useMutation({
    mutationFn: () => apiRequest('/api/v1/printing/presses', { method: 'POST', context: ctx, body: { name: prsName, technology: prsTech, max_sph: Number(prsSph) } }),
    onSuccess: () => { setPrsName(''); inv(); },
  });

  const updatePress = useMutation({
    mutationFn: ({ id, status, add_impressions }: { id: number; status?: string; add_impressions?: number }) =>
      apiRequest(`/api/v1/printing/presses/${id}/update`, { method: 'POST', context: ctx, body: { status, add_impressions } }),
    onSuccess: inv,
  });

  const addDie = useMutation({
    mutationFn: () => apiRequest('/api/v1/printing/dies', { method: 'POST', context: ctx, body: { name: dieName, tool_type: dieType, customer_name: dieCust || null, shelf_location: dieRack } }),
    onSuccess: () => { setDieName(''); setDieCust(''); inv(); },
  });

  const mountDie = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/printing/dies/${id}/mount`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addColorCheck = useMutation({
    mutationFn: () => apiRequest('/api/v1/printing/color-checks', { method: 'POST', context: ctx, body: { job_id: Number(qcJob), target_pantone: qcPantone, delta_e_value: Number(qcDeltaE), inspector_name: qcInspector } }),
    onSuccess: () => { setQcInspector(''); inv(); },
  });

  const jobs = q.data?.jobs ?? [];
  const estimates = q.data?.estimates ?? [];
  const proofs = q.data?.proofs ?? [];
  const substrates = q.data?.substrates ?? [];
  const presses = q.data?.presses ?? [];
  const dies = q.data?.dies_plates ?? [];
  const colorChecks = q.data?.color_checks ?? [];
  const k = q.data?.kpis;

  const nextStage = (cur: string) => {
    const idx = STAGES.indexOf(cur as typeof STAGES[number]);
    return idx >= 0 && idx < STAGES.length - 1 ? STAGES[idx + 1] : 'dispatched';
  };

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Printing, Pre-Press, Cost Estimator & Packaging ERP</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Offset, digital, flexo & wide-format print estimation, artwork proofing, press floor job tickets, waste tracking, and paper/ink inventory.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`printing-${tab}.csv`, tab === 'jobs' ? jobs : tab === 'estimates' ? estimates : tab === 'proofs' ? proofs : substrates)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Press Floor Jobs</div><div className="kpi-value">{k?.active_jobs ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Pending Client Proofs</div><div className="kpi-value">{k?.pending_proofs ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Open Print Quotes</div><div className="kpi-value">${(k?.quoted_pipeline ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Low-Stock Paper / Ink</div><div className="kpi-value">{k?.low_stock_substrates ?? 0}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'jobs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('jobs')}>Press Floor Jobs ({jobs.length})</button>
        <button className={`btn ${tab === 'estimates' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('estimates')}>Print Cost Estimator ({estimates.length})</button>
        <button className={`btn ${tab === 'proofs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('proofs')}>Pre-Press & Proofs ({proofs.length})</button>
        <button className={`btn ${tab === 'substrates' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('substrates')}>Paper, Ink & Plates ({substrates.length})</button>
        <button className={`btn ${tab === 'presses' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('presses')}>Press Fleet ({presses.length})</button>
        <button className={`btn ${tab === 'dies' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('dies')}>Dies & Moulds ({dies.length})</button>
        <button className={`btn ${tab === 'colorqc' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('colorqc')}>Color QC ΔE ({colorChecks.length})</button>
      </div>

      {tab === 'jobs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Press Floor Job Tickets & Machine Queue</h3>
          <table className="table">
            <thead><tr><th>Job #</th><th>Customer & Title</th><th>Press Machine</th><th>Qty / Waste</th><th>Specs</th><th>Stage</th><th>Action</th></tr></thead>
            <tbody>
              {jobs.map((j) => (
                <tr key={j.id}>
                  <td><code>{j.job_number}</code></td>
                  <td><strong>{j.job_title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{j.customer_name}</div></td>
                  <td>{j.press_machine}</td>
                  <td>{j.quantity.toLocaleString()} <span style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>({j.waste_sheets} waste)</span></td>
                  <td style={{ fontSize: 12 }}>{j.color_spec} • {j.finishing}</td>
                  <td><span className={`badge ${j.stage === 'dispatched' ? 'badge-active' : 'badge-warn'}`}>{j.stage}</span></td>
                  <td>
                    {j.stage !== 'dispatched' && (
                      <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => advanceJob.mutate({ id: j.id, stage: nextStage(j.stage), waste_sheets: j.waste_sheets + (j.stage === 'printing' ? 25 : 0) })}>
                        → {nextStage(j.stage)}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'estimates' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Instant Print Cost Estimator & Quote-to-Job</h3>
          <form onSubmit={(e) => { e.preventDefault(); addEst.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer Name" value={estCust} onChange={(e) => setEstCust(e.target.value)} required />
            <input className="input" placeholder="Print Job Title (e.g. Product Boxes)" value={estTitle} onChange={(e) => setEstTitle(e.target.value)} required />
            <select className="select" value={estMethod} onChange={(e) => setEstMethod(e.target.value as 'offset' | 'digital' | 'flexo' | 'wide_format' | 'screen')}>
              <option value="offset">Offset Litho</option><option value="digital">Digital Press</option><option value="flexo">Flexo Packaging</option><option value="wide_format">Wide-Format UV</option><option value="screen">Screen Print</option>
            </select>
            <input className="input" type="number" placeholder="Quantity" value={estQty} onChange={(e) => setEstQty(e.target.value)} required />
            <input className="input" placeholder="Paper / Substrate GSM" value={estSub} onChange={(e) => setEstSub(e.target.value)} />
            <input className="input" placeholder="Colors (e.g. 4+4 CMYK)" value={estColor} onChange={(e) => setEstColor(e.target.value)} />
            <input className="input" placeholder="Finishing (UV, Die-Cut, Foil)" value={estFinish} onChange={(e) => setEstFinish(e.target.value)} />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Plate/Setup $" value={estSetup} onChange={(e) => setEstSetup(e.target.value)} required />
              <input className="input" type="number" step="0.01" placeholder="Unit $" value={estUnit} onChange={(e) => setEstUnit(e.target.value)} required />
              <input className="input" type="number" step="1" placeholder="Margin %" value={estMargin} onChange={(e) => setEstMargin(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit">Calculate & Save Quote</button>
          </form>
          <table className="table">
            <thead><tr><th>Quote #</th><th>Customer & Job</th><th>Method / Qty</th><th>Quoted Price</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {estimates.map((e) => (
                <tr key={e.id}>
                  <td><code>{e.quote_number}</code></td>
                  <td><strong>{e.job_title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{e.customer_name} • {e.substrate_spec}</div></td>
                  <td>{e.print_method} • {e.quantity.toLocaleString()}</td>
                  <td><strong>${Number(e.quoted_price).toLocaleString(undefined, { minimumFractionDigits: 2 })}</strong></td>
                  <td><span className={`badge ${e.status === 'converted' ? 'badge-active' : 'badge-warn'}`}>{e.status}</span></td>
                  <td>{e.status === 'quoted' && <button className="btn btn-primary" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => convertEst.mutate(e.id)}>Convert to Job →</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'proofs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Pre-Press Artwork & Client Proof Approvals</h3>
          <table className="table">
            <thead><tr><th>Job #</th><th>Job Title</th><th>Artwork</th><th>Color Profile</th><th>Status</th><th>Approval</th></tr></thead>
            <tbody>
              {proofs.map((p) => (
                <tr key={p.id}>
                  <td><code>{p.job_number}</code></td>
                  <td><strong>{p.job_title}</strong> ({p.customer_name})</td>
                  <td><code>{p.artwork_version}</code> {p.bleed_verified ? '✓ Bleed OK' : ''}</td>
                  <td>{p.color_profile}</td>
                  <td><span className={`badge ${p.status === 'approved_for_press' ? 'badge-active' : p.status === 'revision_requested' ? 'badge-danger' : 'badge-warn'}`}>{p.status}</span></td>
                  <td>
                    {p.status !== 'approved_for_press' && (
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveProof.mutate({ id: p.id, status: 'approved_for_press' })}>Approve for Press</button>
                        <button className="btn btn-danger" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveProof.mutate({ id: p.id, status: 'revision_requested' })}>Revise</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'substrates' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Paper Stock, Offset Inks, CTP Plates & Vinyl Substrates</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSub.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Substrate Name (e.g. 300 GSM Gloss Art)" value={subName} onChange={(e) => setSubName(e.target.value)} required />
            <select className="select" value={subCat} onChange={(e) => setSubCat(e.target.value as 'paper' | 'ink' | 'plate' | 'vinyl' | 'foil')}>
              <option value="paper">Paper / Board</option><option value="ink">Ink (CMYK/Pantone)</option><option value="plate">CTP Plates</option><option value="vinyl">Vinyl / Banner Roll</option><option value="foil">Hot Foil</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="GSM" value={subGsm} onChange={(e) => setSubGsm(e.target.value)} />
              <input className="input" type="number" placeholder="Stock" value={subQty} onChange={(e) => setSubQty(e.target.value)} required />
              <input className="input" type="number" placeholder="Reorder" value={subReorder} onChange={(e) => setSubReorder(e.target.value)} />
              <input className="input" style={{ width: 80 }} value={subUnit} onChange={(e) => setSubUnit(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit">Add Substrate</button>
          </form>
          <table className="table">
            <thead><tr><th>SKU</th><th>Substrate</th><th>Category</th><th>Stock Balance</th><th>Action</th></tr></thead>
            <tbody>
              {substrates.map((s) => {
                const isLow = Number(s.stock_qty) <= Number(s.reorder_level);
                return (
                  <tr key={s.id}>
                    <td><code>{s.sku_code}</code></td>
                    <td><strong>{s.name}</strong> {s.gsm > 0 && `(${s.gsm} GSM)`}</td>
                    <td>{s.category}</td>
                    <td><strong>{Number(s.stock_qty).toLocaleString()} {s.unit}</strong> {isLow && <span className="badge badge-danger" style={{ marginLeft: 6 }}>LOW STOCK</span>}</td>
                    <td>
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => consumeSub.mutate({ id: s.id, qty: s.category === 'paper' ? 500 : 2 })}>Issue</button>
                        <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => restockSub.mutate({ id: s.id, qty: s.category === 'paper' ? 5000 : 20 })}>+Restock</button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'presses' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Printing Press Fleet & Impression Counters</h3>
          <form onSubmit={(e) => { e.preventDefault(); addPress.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Press Name (e.g. Heidelberg XL 106)" value={prsName} onChange={(e) => setPrsName(e.target.value)} required />
            <select className="select" value={prsTech} onChange={(e) => setPrsTech(e.target.value as 'offset' | 'digital' | 'flexo' | 'wide_format' | 'finishing')}>
              <option value="offset">Offset Litho</option><option value="digital">Digital Press</option><option value="flexo">Flexo</option><option value="wide_format">Wide-Format UV</option><option value="finishing">Die-Cut / Finishing</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="Max SPH" value={prsSph} onChange={(e) => setPrsSph(e.target.value)} />
              <button className="btn btn-teal" type="submit">Add Press</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Machine</th><th>Speed</th><th>Impressions</th><th>Status</th><th>Controls</th></tr></thead>
            <tbody>
              {presses.map((p) => (
                <tr key={p.id}>
                  <td><code>{p.press_code}</code></td>
                  <td><strong>{p.name}</strong> ({p.technology})</td>
                  <td>{p.max_sph.toLocaleString()} SPH</td>
                  <td><strong>{p.impressions_counter.toLocaleString()}</strong></td>
                  <td><span className={`badge ${p.status === 'running' ? 'badge-active' : p.status === 'maintenance' ? 'badge-danger' : 'badge-warn'}`}>{p.status}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 5 }}>
                      <button className="btn btn-primary" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => updatePress.mutate({ id: p.id, status: p.status === 'running' ? 'idle' : 'running' })}>{p.status === 'running' ? 'Stop' : 'Start Run'}</button>
                      <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => updatePress.mutate({ id: p.id, add_impressions: 10000 })}>+10k Imp.</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'dies' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Die-Cut Moulds, CTP Plates & Flexo Cylinder Library</h3>
          <form onSubmit={(e) => { e.preventDefault(); addDie.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Tool Name (e.g. Tuck-End Box Die 120x80)" value={dieName} onChange={(e) => setDieName(e.target.value)} required />
            <select className="select" value={dieType} onChange={(e) => setDieType(e.target.value as 'die_cut' | 'ctp_plate' | 'flexo_cylinder' | 'emboss_block')}>
              <option value="die_cut">Die-Cut Mould</option><option value="ctp_plate">CTP Plate Set</option><option value="flexo_cylinder">Flexo Cylinder</option><option value="emboss_block">Emboss / Foil Block</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Customer" value={dieCust} onChange={(e) => setDieCust(e.target.value)} />
              <input className="input" placeholder="Shelf" value={dieRack} onChange={(e) => setDieRack(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit">Register Tool</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Tool</th><th>Rack</th><th>Runs</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {dies.map((d) => (
                <tr key={d.id}>
                  <td><code>{d.tool_code}</code></td>
                  <td><strong>{d.name}</strong> ({d.tool_type}){d.customer_name && <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{d.customer_name}</div>}</td>
                  <td>{d.shelf_location}</td>
                  <td><strong>{d.usage_count}</strong></td>
                  <td><span className={`badge ${d.status === 'on_press' ? 'badge-warn' : 'badge-active'}`}>{d.status}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => mountDie.mutate(d.id)}>{d.status === 'on_press' ? 'Return to Rack' : 'Mount on Press'}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'colorqc' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Pantone & Spectrophotometer Color QC (ΔE ≤ 2.0 Pass)</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (qcJob) addColorCheck.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={qcJob} onChange={(e) => setQcJob(e.target.value)} required>
              <option value="">Select Print Job...</option>
              {jobs.map((j) => <option key={j.id} value={j.id}>{j.job_number} — {j.job_title}</option>)}
            </select>
            <input className="input" placeholder="Target Pantone / CMYK" value={qcPantone} onChange={(e) => setQcPantone(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.1" placeholder="ΔE Value" value={qcDeltaE} onChange={(e) => setQcDeltaE(e.target.value)} required />
              <input className="input" placeholder="QC Inspector" value={qcInspector} onChange={(e) => setQcInspector(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit" disabled={!qcJob}>Log ΔE Reading</button>
          </form>
          <table className="table">
            <thead><tr><th>Job #</th><th>Target Color</th><th>ΔE Reading</th><th>Inspector</th><th>Result</th></tr></thead>
            <tbody>
              {colorChecks.map((c) => (
                <tr key={c.id}>
                  <td><code>{c.job_number}</code></td>
                  <td><strong>{c.target_pantone}</strong></td>
                  <td><code>ΔE {Number(c.delta_e_value).toFixed(2)}</code></td>
                  <td>{c.inspector_name}</td>
                  <td><span className={`badge ${c.result === 'pass' ? 'badge-active' : 'badge-danger'}`}>{c.result.toUpperCase()}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
