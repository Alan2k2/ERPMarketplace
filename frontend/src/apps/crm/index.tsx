import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Contact { id: number; name: string; email: string | null; phone: string | null; organization: string | null; }
interface Lead { id: number; title: string; source: string; status: string; estimated_value: string; currency: string; }
interface Deal { id: number; title: string; stage: string; amount: string; currency: string; won_at: string | null; contact: { id: number; name: string } | null; }

const STAGES: Array<{ key: string; label: string }> = [
  { key: 'prospecting', label: 'Prospecting' },
  { key: 'proposal', label: 'Proposal' },
  { key: 'negotiation', label: 'Negotiation' },
  { key: 'won', label: 'Closed Won' },
];

export default function CrmApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'pipeline' | 'leads' | 'contacts'>('pipeline');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const [contactName, setContactName] = useState('');
  const [contactEmail, setContactEmail] = useState('');
  const [contactOrg, setContactOrg] = useState('');

  const [leadTitle, setLeadTitle] = useState('');
  const [leadValue, setLeadValue] = useState('');

  const [dealTitle, setDealTitle] = useState('');
  const [dealAmount, setDealAmount] = useState('');
  const [dealStage, setDealStage] = useState('prospecting');
  const [dealContactId, setDealContactId] = useState('');

  const ctx = { tenantId, companyId };

  const contactsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'crm', 'contacts'],
    queryFn: () => apiRequest<{ data: Contact[] }>('/api/v1/crm/contacts', { context: ctx }),
  });

  const leadsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'crm', 'leads'],
    queryFn: () => apiRequest<{ data: Lead[] }>('/api/v1/crm/leads', { context: ctx }),
  });

  const dealsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'crm', 'deals'],
    queryFn: () => apiRequest<{ data: Deal[] }>('/api/v1/crm/deals', { context: ctx }),
  });

  const createContact = useMutation({
    mutationFn: () => apiRequest('/api/v1/crm/contacts', { method: 'POST', context: ctx, body: { name: contactName, email: contactEmail || null, organization: contactOrg || null } }),
    onSuccess: () => { setError(null); setSuccess('Contact added.'); setContactName(''); setContactEmail(''); setContactOrg(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }); },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createLead = useMutation({
    mutationFn: () => apiRequest('/api/v1/crm/leads', { method: 'POST', context: ctx, body: { title: leadTitle, estimated_value: Number(leadValue || 0) } }),
    onSuccess: () => { setError(null); setSuccess('Lead captured.'); setLeadTitle(''); setLeadValue(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }); },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createDeal = useMutation({
    mutationFn: () => apiRequest('/api/v1/crm/deals', { method: 'POST', context: ctx, body: { title: dealTitle, stage: dealStage, amount: Number(dealAmount), contact_id: dealContactId ? Number(dealContactId) : null } }),
    onSuccess: () => { setError(null); setSuccess('Opportunity added to Kanban pipeline.'); setDealTitle(''); setDealAmount(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }); },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const winDeal = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/crm/deals/${id}/win`, { method: 'POST', context: ctx }),
    onSuccess: () => { setError(null); setSuccess('Deal marked Closed Won! Event crm.deal.won.v1 queued for Accounting.'); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }); },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const convertLead = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/crm/leads/${id}/convert`, { method: 'POST', context: ctx }),
    onSuccess: () => { setError(null); setSuccess('Lead qualified and converted into a Deal in the Proposal stage!'); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }); },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const moveStage = useMutation({
    mutationFn: ({ id, stage }: { id: number; stage: string }) => apiRequest(`/api/v1/crm/deals/${id}/stage`, { method: 'POST', context: ctx, body: { stage } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] }),
  });

  const contacts = contactsQuery.data?.data ?? [];
  const leads = leadsQuery.data?.data ?? [];
  const deals = dealsQuery.data?.data ?? [];
  const totalPipeline = deals.reduce((acc, d) => acc + Number(d.amount), 0);
  const wonValue = deals.filter((d) => d.stage === 'won').reduce((acc, d) => acc + Number(d.amount), 0);

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">CRM & Visual Sales Pipeline</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Kanban opportunity pipeline, leads, and contacts with event-driven Accounting revenue sync.
          </p>
        </div>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Total Pipeline Value</div><div className="kpi-value">${totalPipeline.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Closed Won Revenue</div><div className="kpi-value">${wonValue.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Active Deals</div><div className="kpi-value">{deals.length}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Contacts / Leads</div><div className="kpi-value">{contacts.length} / {leads.length}</div></div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'pipeline' ? 'active' : ''}`} onClick={() => setTab('pipeline')}>Kanban Pipeline ({deals.length})</button>
        <button className={`tab-btn ${tab === 'leads' ? 'active' : ''}`} onClick={() => setTab('leads')}>Leads ({leads.length})</button>
        <button className={`tab-btn ${tab === 'contacts' ? 'active' : ''}`} onClick={() => setTab('contacts')}>Contacts ({contacts.length})</button>
      </div>

      {tab === 'pipeline' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createDeal.mutate(); }} className="grid-3">
              <div><label className="label">Deal Title</label><input className="input" placeholder="Enterprise ERP Annual Contract" value={dealTitle} onChange={(e) => setDealTitle(e.target.value)} required /></div>
              <div><label className="label">Amount</label><input className="input" type="number" step="0.01" min="0" value={dealAmount} onChange={(e) => setDealAmount(e.target.value)} required /></div>
              <div>
                <label className="label">Stage</label>
                <select className="select" value={dealStage} onChange={(e) => setDealStage(e.target.value)}>
                  <option value="prospecting">Prospecting</option><option value="proposal">Proposal</option><option value="negotiation">Negotiation</option>
                </select>
              </div>
              <div>
                <label className="label">Contact</label>
                <select className="select" value={dealContactId} onChange={(e) => setDealContactId(e.target.value)}>
                  <option value="">None</option>
                  {contacts.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Add Opportunity</button></div>
            </form>
          </div>

          <div className="kanban-grid">
            {STAGES.map((st) => {
              const colDeals = deals.filter((d) => d.stage === st.key);
              const colSum = colDeals.reduce((a, b) => a + Number(b.amount), 0);
              return (
                <div className="kanban-col" key={st.key}>
                  <div className="kanban-col-title">
                    <span>{st.label} ({colDeals.length})</span>
                    <span>${colSum.toLocaleString()}</span>
                  </div>
                  {colDeals.map((d) => (
                    <div className="kanban-card" key={d.id}>
                      <div style={{ fontWeight: 700, fontSize: 13.5, color: 'var(--navy-900)' }}>{d.title}</div>
                      <div style={{ fontSize: 12, color: 'var(--slate-500)', margin: '4px 0 8px' }}>{d.contact?.name ?? 'Direct Account'}</div>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 4 }}>
                        <strong>{d.currency} {Number(d.amount).toLocaleString()}</strong>
                        {d.stage === 'prospecting' ? (
                          <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11 }} onClick={() => moveStage.mutate({ id: d.id, stage: 'proposal' })}>→ Proposal</button>
                        ) : d.stage === 'proposal' ? (
                          <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11 }} onClick={() => moveStage.mutate({ id: d.id, stage: 'negotiation' })}>→ Negotiate</button>
                        ) : d.stage === 'negotiation' ? (
                          <button className="btn btn-teal" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => winDeal.mutate(d.id)}>Mark Won</button>
                        ) : (
                          <span className="badge badge-active">Won</span>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              );
            })}
          </div>
        </>
      )}

      {tab === 'leads' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createLead.mutate(); }} className="grid-3">
              <div><label className="label">Lead Title</label><input className="input" placeholder="Inbound SaaS Inquiry" value={leadTitle} onChange={(e) => setLeadTitle(e.target.value)} required /></div>
              <div><label className="label">Estimated Value</label><input className="input" type="number" step="0.01" value={leadValue} onChange={(e) => setLeadValue(e.target.value)} /></div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Add Lead</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Title</th><th>Source</th><th>Value</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {leads.map((l) => (
                  <tr key={l.id}>
                    <td><strong>{l.title}</strong></td>
                    <td>{l.source}</td>
                    <td>{l.currency} {Number(l.estimated_value).toFixed(2)}</td>
                    <td><span className={`badge ${l.status === 'qualified' ? 'badge-active' : 'badge-muted'}`}>{l.status}</span></td>
                    <td>
                      {l.status !== 'qualified' && (
                        <button className="btn btn-teal" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => convertLead.mutate(l.id)}>
                          Convert to Deal →
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'contacts' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createContact.mutate(); }} className="grid-3">
              <div><label className="label">Name</label><input className="input" placeholder="Jane Doe" value={contactName} onChange={(e) => setContactName(e.target.value)} required /></div>
              <div><label className="label">Email</label><input className="input" type="email" placeholder="jane@acme.com" value={contactEmail} onChange={(e) => setContactEmail(e.target.value)} /></div>
              <div><label className="label">Organization</label><input className="input" placeholder="Acme Corp" value={contactOrg} onChange={(e) => setContactOrg(e.target.value)} /></div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Add Contact</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Name</th><th>Email</th><th>Organization</th></tr></thead>
              <tbody>
                {contacts.map((c) => (
                  <tr key={c.id}><td><strong>{c.name}</strong></td><td>{c.email ?? '—'}</td><td>{c.organization ?? '—'}</td></tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
