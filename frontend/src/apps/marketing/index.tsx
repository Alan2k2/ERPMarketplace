import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function MarketingApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [name, setName] = useState(''); const [channel, setChannel] = useState('email'); const [budget, setBudget] = useState('');
  const [cust, setCust] = useState(''); const [rating, setRating] = useState('5'); const [comment, setComment] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'marketing'],
    queryFn: () => apiRequest<{
      campaigns: Array<{ id: number; name: string; channel: string; budget: string; status: string }>;
      surveys: Array<{ id: number; customer_name: string; rating: number; comment: string | null }>;
    }>('/api/v1/marketing/overview', { context: ctx }),
  });

  const addCmp = useMutation({
    mutationFn: () => apiRequest('/api/v1/marketing/campaigns', { method: 'POST', context: ctx, body: { name, channel, budget: Number(budget || 0) } }),
    onSuccess: () => { setName(''); setBudget(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'marketing'] }); },
  });

  const addSrv = useMutation({
    mutationFn: () => apiRequest('/api/v1/marketing/surveys', { method: 'POST', context: ctx, body: { customer_name: cust, rating: Number(rating), comment: comment || null } }),
    onSuccess: () => { setCust(''); setComment(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'marketing'] }); },
  });

  const addLead = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/marketing/campaigns/${id}/lead`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'marketing'] }),
  });

  const surveys = q.data?.surveys ?? [];
  const avgRating = surveys.length > 0 ? (surveys.reduce((a, b) => a + b.rating, 0) / surveys.length).toFixed(1) : '—';

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Marketing Campaigns & Customer NPS</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Omnichannel marketing campaigns, budgets, and customer satisfaction surveys.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Active Campaigns</div><div className="kpi-value">{(q.data?.campaigns ?? []).length}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Average Customer Rating</div><div className="kpi-value">{avgRating} ★</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Campaigns</h3>
          <form onSubmit={(e) => { e.preventDefault(); addCmp.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Campaign Name" value={name} onChange={(e) => setName(e.target.value)} required />
            <select className="select" value={channel} onChange={(e) => setChannel(e.target.value)}><option value="email">Email</option><option value="social">Social</option><option value="sms">SMS</option></select>
            <input className="input" type="number" placeholder="Budget" value={budget} onChange={(e) => setBudget(e.target.value)} />
            <button className="btn btn-teal" type="submit">Launch Campaign</button>
          </form>
          <table className="table"><thead><tr><th>Name</th><th>Channel</th><th>Budget</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.campaigns ?? []).map((c) => <tr key={c.id}><td><strong>{c.name}</strong></td><td style={{ textTransform: 'uppercase' }}>{c.channel}</td><td>${Number(c.budget).toLocaleString()}</td><td><span className="badge badge-active">{c.status}</span></td><td><button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => addLead.mutate(c.id)}>+1 Lead</button></td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Customer Feedback & NPS</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSrv.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Customer" value={cust} onChange={(e) => setCust(e.target.value)} required />
            <select className="select" value={rating} onChange={(e) => setRating(e.target.value)}><option value="5">5 ★</option><option value="4">4 ★</option><option value="3">3 ★</option><option value="2">2 ★</option><option value="1">1 ★</option></select>
            <input className="input" placeholder="Feedback note" value={comment} onChange={(e) => setComment(e.target.value)} />
            <button className="btn btn-primary" type="submit">Record Survey</button>
          </form>
          <table className="table"><thead><tr><th>Customer</th><th>Rating</th><th>Comment</th></tr></thead><tbody>
            {(q.data?.surveys ?? []).map((s) => <tr key={s.id}><td><strong>{s.customer_name}</strong></td><td><span className="badge badge-brand">{s.rating} / 5 ★</span></td><td>{s.comment ?? '—'}</td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
