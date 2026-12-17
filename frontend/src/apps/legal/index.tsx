import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function LegalApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [title, setTitle] = useState(''); const [party, setParty] = useState(''); const [val, setVal] = useState('');
  const [caseTitle, setCaseTitle] = useState(''); const [counsel, setCounsel] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'legal'],
    queryFn: () => apiRequest<{
      contracts: Array<{ id: number; contract_number: string; title: string; counterparty: string; value: string; status: string }>;
      cases: Array<{ id: number; case_number: string; title: string; counsel: string | null; status: string }>;
    }>('/api/v1/legal/overview', { context: ctx }),
  });

  const addContract = useMutation({
    mutationFn: () => apiRequest('/api/v1/legal/contracts', { method: 'POST', context: ctx, body: { title, counterparty: party, value: Number(val || 0) } }),
    onSuccess: () => { setTitle(''); setParty(''); setVal(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'legal'] }); },
  });

  const renew = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/legal/contracts/${id}/renew`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'legal'] }),
  });

  const addCase = useMutation({
    mutationFn: () => apiRequest('/api/v1/legal/cases', { method: 'POST', context: ctx, body: { title: caseTitle, counsel: counsel || null } }),
    onSuccess: () => { setCaseTitle(''); setCounsel(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'legal'] }); },
  });

  const closeCase = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/legal/cases/${id}/close`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'legal'] }),
  });

  const totalValue = (q.data?.contracts ?? []).reduce((a, b) => a + Number(b.value), 0);

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Legal, Contracts & Renewals</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Corporate contract lifecycle, renewals, and legal matter tracking.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Contract Portfolio</div><div className="kpi-value">${totalValue.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Contracts / Legal Cases</div><div className="kpi-value">{(q.data?.contracts ?? []).length} / {(q.data?.cases ?? []).length}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Corporate Contracts</h3>
          <form onSubmit={(e) => { e.preventDefault(); addContract.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Contract Title" value={title} onChange={(e) => setTitle(e.target.value)} required />
            <input className="input" placeholder="Counterparty" value={party} onChange={(e) => setParty(e.target.value)} required />
            <input className="input" type="number" placeholder="Value ($)" value={val} onChange={(e) => setVal(e.target.value)} />
            <button className="btn btn-teal" type="submit">Register Contract</button>
          </form>
          <table className="table"><thead><tr><th>#</th><th>Title</th><th>Counterparty</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.contracts ?? []).map((c) => <tr key={c.id}><td><strong>{c.contract_number}</strong></td><td>{c.title}</td><td>{c.counterparty}</td><td><span className="badge badge-active">{c.status}</span></td><td>{c.status !== 'renewed' && <button className="btn btn-outline" onClick={() => renew.mutate(c.id)}>Renew</button>}</td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Legal Cases & Notices</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCase.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Matter Title" value={caseTitle} onChange={(e) => setCaseTitle(e.target.value)} required />
            <input className="input" placeholder="Legal Counsel" value={counsel} onChange={(e) => setCounsel(e.target.value)} />
            <button className="btn btn-primary" type="submit">Log Case</button>
          </form>
          <table className="table"><thead><tr><th>Case #</th><th>Title</th><th>Counsel</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.cases ?? []).map((c) => <tr key={c.id}><td><strong>{c.case_number}</strong></td><td>{c.title}</td><td>{c.counsel ?? '—'}</td><td><span className={`badge ${c.status === 'closed' ? 'badge-active' : 'badge-warn'}`}>{c.status}</span></td><td>{c.status !== 'closed' && <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => closeCase.mutate(c.id)}>Close Case</button>}</td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
