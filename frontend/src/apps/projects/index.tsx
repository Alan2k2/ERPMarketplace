import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Project {
  id: number;
  code: string;
  name: string;
  client_name: string | null;
  budget: string;
  currency: string;
  status: string;
}

interface Timesheet {
  id: number;
  work_date: string;
  hours: string;
  billable_amount: string;
  currency: string;
  description: string;
  status: string;
  project: { id: number; code: string; name: string } | null;
}

interface Ticket {
  id: number;
  ticket_number: string;
  subject: string;
  priority: string;
  sla_hours: number;
  status: string;
}

export default function ProjectsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'projects' | 'timesheets' | 'tickets'>('projects');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [budget, setBudget] = useState('');

  const [tsPrjId, setTsPrjId] = useState('');
  const [tsHours, setTsHours] = useState('8');
  const [tsRate, setTsRate] = useState('150');
  const [tsDesc, setTsDesc] = useState('');

  const [ticketSubj, setTicketSubj] = useState('');
  const [ticketPrio, setTicketPrio] = useState('high');

  const ctx = { tenantId, companyId };

  const projectsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'projects', 'list'],
    queryFn: () => apiRequest<{ data: Project[] }>('/api/v1/projects/list', { context: ctx }),
  });

  const tsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'projects', 'timesheets'],
    queryFn: () => apiRequest<{ data: Timesheet[] }>('/api/v1/projects/timesheets', { context: ctx }),
  });

  const ticketsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'projects', 'tickets'],
    queryFn: () => apiRequest<{ data: Ticket[] }>('/api/v1/projects/tickets', { context: ctx }),
  });

  const createProject = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/projects/list', {
        method: 'POST',
        context: ctx,
        body: { code, name, budget: Number(budget) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Project created.');
      setCode('');
      setName('');
      setBudget('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'projects'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createTs = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/projects/timesheets', {
        method: 'POST',
        context: ctx,
        body: {
          project_id: Number(tsPrjId),
          work_date: new Date().toISOString().slice(0, 10),
          hours: Number(tsHours),
          hourly_rate: Number(tsRate),
          description: tsDesc,
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Timesheet submitted.');
      setTsDesc('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'projects'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const approveTs = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/projects/timesheets/${id}/approve`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null);
      setSuccess('Timesheet approved & projects.timesheet.approved.v1 recorded in Outbox.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'projects'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createTicket = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/projects/tickets', {
        method: 'POST',
        context: ctx,
        body: { subject: ticketSubj, priority: ticketPrio },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Support ticket opened.');
      setTicketSubj('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'projects'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const resolveTicket = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/projects/tickets/${id}/resolve`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'projects'] }),
  });

  const projects = projectsQuery.data?.data ?? [];
  const timesheets = tsQuery.data?.data ?? [];
  const tickets = ticketsQuery.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Projects, Timesheets & Helpdesk</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Project delivery, billable timesheets with Accounting Outbox billing, and SLA helpdesk tickets.
          </p>
        </div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'projects' ? 'active' : ''}`} onClick={() => setTab('projects')}>Projects ({projects.length})</button>
        <button className={`tab-btn ${tab === 'timesheets' ? 'active' : ''}`} onClick={() => setTab('timesheets')}>Timesheets ({timesheets.length})</button>
        <button className={`tab-btn ${tab === 'tickets' ? 'active' : ''}`} onClick={() => setTab('tickets')}>Helpdesk SLA ({tickets.length})</button>
      </div>

      {tab === 'projects' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createProject.mutate(); }} className="grid-3">
              <div><label className="label">Code</label><input className="input" placeholder="PRJ-ERP-01" value={code} onChange={(e) => setCode(e.target.value)} required /></div>
              <div><label className="label">Project Name</label><input className="input" placeholder="ERP Rollout Phase 1" value={name} onChange={(e) => setName(e.target.value)} required /></div>
              <div><label className="label">Budget</label><input className="input" type="number" min="0" value={budget} onChange={(e) => setBudget(e.target.value)} required /></div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Create Project</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Code</th><th>Name</th><th>Budget</th><th>Status</th></tr></thead>
              <tbody>
                {projects.map((p) => (
                  <tr key={p.id}>
                    <td><strong>{p.code}</strong></td>
                    <td>{p.name}</td>
                    <td>{p.currency} {Number(p.budget).toFixed(2)}</td>
                    <td><span className="badge badge-active">{p.status}</span></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'timesheets' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createTs.mutate(); }} className="grid-3">
              <div>
                <label className="label">Project</label>
                <select className="select" value={tsPrjId} onChange={(e) => setTsPrjId(e.target.value)} required>
                  <option value="">Select project...</option>
                  {projects.map((p) => <option key={p.id} value={p.id}>{p.code} — {p.name}</option>)}
                </select>
              </div>
              <div><label className="label">Hours</label><input className="input" type="number" step="0.5" value={tsHours} onChange={(e) => setTsHours(e.target.value)} required /></div>
              <div><label className="label">Hourly Rate</label><input className="input" type="number" step="1" value={tsRate} onChange={(e) => setTsRate(e.target.value)} required /></div>
              <div><label className="label">Description</label><input className="input" placeholder="Architecture consulting" value={tsDesc} onChange={(e) => setTsDesc(e.target.value)} required /></div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Log Timesheet</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Project</th><th>Description</th><th>Hours</th><th>Billable</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {timesheets.map((t) => (
                  <tr key={t.id}>
                    <td><strong>{t.project?.code}</strong></td>
                    <td>{t.description}</td>
                    <td>{t.hours}h</td>
                    <td>{t.currency} {Number(t.billable_amount).toFixed(2)}</td>
                    <td><span className={`badge ${t.status === 'approved' ? 'badge-active' : 'badge-warn'}`}>{t.status}</span></td>
                    <td>{t.status !== 'approved' && <button className="btn btn-teal" onClick={() => approveTs.mutate(t.id)}>Approve & Bill</button>}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'tickets' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createTicket.mutate(); }} className="grid-3">
              <div><label className="label">Subject</label><input className="input" placeholder="Invoice PDF export issue" value={ticketSubj} onChange={(e) => setTicketSubj(e.target.value)} required /></div>
              <div>
                <label className="label">Priority</label>
                <select className="select" value={ticketPrio} onChange={(e) => setTicketPrio(e.target.value)}>
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                  <option value="critical">Critical</option>
                </select>
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Open Ticket</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Ticket #</th><th>Subject</th><th>Priority</th><th>SLA</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {tickets.map((tk) => (
                  <tr key={tk.id}>
                    <td><strong>{tk.ticket_number}</strong></td>
                    <td>{tk.subject}</td>
                    <td style={{ textTransform: 'uppercase' }}>{tk.priority}</td>
                    <td>{tk.sla_hours}h</td>
                    <td><span className={`badge ${tk.status === 'resolved' ? 'badge-active' : 'badge-warn'}`}>{tk.status}</span></td>
                    <td>{tk.status !== 'resolved' && <button className="btn btn-teal" onClick={() => resolveTicket.mutate(tk.id)}>Resolve</button>}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
