import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function ProcurementApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'vendors' | 'prs' | 'rfqs'>('vendors');
  const [search, setSearch] = useState('');
  const [supName, setSupName] = useState('');
  const [supCat, setSupCat] = useState('Raw Materials');
  const [supRating, setSupRating] = useState('5');
  const [reqDept, setReqDept] = useState('');
  const [reqDesc, setReqDesc] = useState('');
  const [reqCost, setReqCost] = useState('2500');
  const [rfqTitle, setRfqTitle] = useState('');
  const [rfqSupplier, setRfqSupplier] = useState('');
  const [rfqAmount, setRfqAmount] = useState('12000');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'procurement'],
    queryFn: () =>
      apiRequest<{
        suppliers: Array<{ id: number; vendor_code: string; name: string; category: string; rating: number; status: string }>;
        requisitions: Array<{ id: number; req_number: string; department: string; item_description: string; estimated_cost: string; status: string }>;
        rfqs: Array<{ id: number; rfq_number: string; title: string; supplier_name: string | null; quoted_amount: string; status: string }>;
      }>('/api/v1/procurement/overview', { context: ctx }),
  });

  const invalidate = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'procurement'] });

  const addSup = useMutation({
    mutationFn: () => apiRequest('/api/v1/procurement/suppliers', { method: 'POST', context: ctx, body: { name: supName, category: supCat, rating: Number(supRating) } }),
    onSuccess: () => { setSupName(''); invalidate(); },
  });

  const toggleSup = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/procurement/suppliers/${id}/status`, { method: 'POST', context: ctx }),
    onSuccess: invalidate,
  });

  const addReq = useMutation({
    mutationFn: () => apiRequest('/api/v1/procurement/requisitions', { method: 'POST', context: ctx, body: { department: reqDept, item_description: reqDesc, estimated_cost: Number(reqCost) } }),
    onSuccess: () => { setReqDept(''); setReqDesc(''); invalidate(); },
  });

  const decideReq = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'approved' | 'rejected' }) =>
      apiRequest(`/api/v1/procurement/requisitions/${id}/decide`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: invalidate,
  });

  const addRfq = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/procurement/rfqs', {
        method: 'POST',
        context: ctx,
        body: { title: rfqTitle, supplier_id: rfqSupplier ? Number(rfqSupplier) : null, quoted_amount: Number(rfqAmount) },
      }),
    onSuccess: () => { setRfqTitle(''); invalidate(); },
  });

  const awardRfq = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/procurement/rfqs/${id}/award`, { method: 'POST', context: ctx }),
    onSuccess: invalidate,
  });

  const suppliers = (q.data?.suppliers ?? []).filter((s) => !search || s.name.toLowerCase().includes(search.toLowerCase()) || s.vendor_code.toLowerCase().includes(search.toLowerCase()));
  const requisitions = (q.data?.requisitions ?? []).filter((r) => !search || r.item_description.toLowerCase().includes(search.toLowerCase()) || r.req_number.toLowerCase().includes(search.toLowerCase()));
  const rfqs = (q.data?.rfqs ?? []).filter((r) => !search || r.title.toLowerCase().includes(search.toLowerCase()) || r.rfq_number.toLowerCase().includes(search.toLowerCase()));

  const approvedSpend = (q.data?.requisitions ?? []).filter((r) => r.status === 'approved').reduce((acc, r) => acc + Number(r.estimated_cost || 0), 0);
  const awardedRfqTotal = (q.data?.rfqs ?? []).filter((r) => r.status === 'awarded').reduce((acc, r) => acc + Number(r.quoted_amount || 0), 0);

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Procurement, Vendor Qualification, PR & RFQ Bidding</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            End-to-end source-to-pay: vendor scorecards, departmental requisitions, and competitive RFQ bidding.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 8 }}>
          <input className="input" style={{ width: 220 }} placeholder="Search vendors, PRs, RFQs..." value={search} onChange={(e) => setSearch(e.target.value)} />
          <button
            className="btn btn-outline"
            onClick={() => exportToCsv(`procurement-${tab}.csv`, tab === 'vendors' ? suppliers : tab === 'prs' ? requisitions : rfqs)}
          >
            Export CSV
          </button>
        </div>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Qualified Vendors</div><div className="kpi-value">{(q.data?.suppliers ?? []).filter((s) => s.status === 'qualified').length}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Approved PR Spend</div><div className="kpi-value">${approvedSpend.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Open / Awarded RFQs</div><div className="kpi-value">{(q.data?.rfqs ?? []).length} • ${awardedRfqTotal.toLocaleString(undefined, { minimumFractionDigits: 0 })}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
        <button className={`btn ${tab === 'vendors' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('vendors')}>Vendors ({suppliers.length})</button>
        <button className={`btn ${tab === 'prs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('prs')}>Purchase Requisitions ({requisitions.length})</button>
        <button className={`btn ${tab === 'rfqs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('rfqs')}>RFQs & Vendor Bids ({rfqs.length})</button>
      </div>

      {tab === 'vendors' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Vendor Directory & Scorecards</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSup.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Supplier Name" value={supName} onChange={(e) => setSupName(e.target.value)} required />
            <input className="input" placeholder="Category" value={supCat} onChange={(e) => setSupCat(e.target.value)} />
            <select className="select" value={supRating} onChange={(e) => setSupRating(e.target.value)}>
              <option value="5">5 ★ Tier-1</option><option value="4">4 ★ Preferred</option><option value="3">3 ★ Standard</option><option value="2">2 ★ Probation</option>
            </select>
            <button className="btn btn-teal" type="submit">Qualify Vendor</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Supplier</th><th>Category</th><th>Rating</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {suppliers.map((s) => (
                <tr key={s.id}>
                  <td><code>{s.vendor_code}</code></td>
                  <td><strong>{s.name}</strong></td>
                  <td>{s.category}</td>
                  <td>{'★'.repeat(s.rating)}</td>
                  <td><span className={`badge ${s.status === 'qualified' ? 'badge-active' : 'badge-danger'}`}>{s.status}</span></td>
                  <td>
                    <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => toggleSup.mutate(s.id)}>
                      {s.status === 'qualified' ? 'Suspend' : 'Re-Qualify'}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'prs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Purchase Requisitions (PR)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addReq.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Department (e.g. IT)" value={reqDept} onChange={(e) => setReqDept(e.target.value)} required />
            <input className="input" placeholder="Item / Service Description" value={reqDesc} onChange={(e) => setReqDesc(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Est. Cost" value={reqCost} onChange={(e) => setReqCost(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Submit PR</button>
          </form>
          <table className="table">
            <thead><tr><th>PR #</th><th>Dept</th><th>Item</th><th>Est. Cost</th><th>Status</th><th>Decision</th></tr></thead>
            <tbody>
              {requisitions.map((r) => (
                <tr key={r.id}>
                  <td><code>{r.req_number}</code></td>
                  <td>{r.department}</td>
                  <td><strong>{r.item_description}</strong></td>
                  <td>${Number(r.estimated_cost).toLocaleString(undefined, { minimumFractionDigits: 2 })}</td>
                  <td><span className={`badge ${r.status === 'approved' ? 'badge-active' : r.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>
                    {r.status === 'submitted' && (
                      <div style={{ display: 'flex', gap: 6 }}>
                        <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => decideReq.mutate({ id: r.id, status: 'approved' })}>Approve</button>
                        <button className="btn btn-danger" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => decideReq.mutate({ id: r.id, status: 'rejected' })}>Reject</button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'rfqs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Request for Quotation (RFQ) & Vendor Bids</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRfq.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="RFQ Title (e.g. Q4 Packaging Supply)" value={rfqTitle} onChange={(e) => setRfqTitle(e.target.value)} required />
            <select className="select" value={rfqSupplier} onChange={(e) => setRfqSupplier(e.target.value)}>
              <option value="">Any / Open Bid</option>
              {(q.data?.suppliers ?? []).map((s) => <option key={s.id} value={s.id}>{s.vendor_code} — {s.name}</option>)}
            </select>
            <input className="input" type="number" step="0.01" placeholder="Quoted Bid Amount" value={rfqAmount} onChange={(e) => setRfqAmount(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Create RFQ Bid</button>
          </form>
          <table className="table">
            <thead><tr><th>RFQ #</th><th>Title</th><th>Vendor</th><th>Quoted Bid</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {rfqs.map((r) => (
                <tr key={r.id}>
                  <td><code>{r.rfq_number}</code></td>
                  <td><strong>{r.title}</strong></td>
                  <td>{r.supplier_name ?? 'Open Tender'}</td>
                  <td>${Number(r.quoted_amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</td>
                  <td><span className={`badge ${r.status === 'awarded' ? 'badge-active' : 'badge-warn'}`}>{r.status}</span></td>
                  <td>
                    {r.status === 'open' && (
                      <button className="btn btn-primary" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => awardRfq.mutate(r.id)}>Award Contract</button>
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
