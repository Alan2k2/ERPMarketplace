import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, Download, Info, Kanban, Sparkles, Table2 } from 'lucide-react';
import { apiRequest } from '../lib/api';

interface ModuleMeta {
  num: string;
  name: string;
  family: string;
  scope: string;
  app_slug: string;
  wave: number;
}

interface ModuleRecordItem {
  id: number;
  reference_code: string;
  title: string;
  counterparty: string | null;
  category: string | null;
  amount: string;
  quantity: string;
  currency: string;
  target_date: string | null;
  priority: string;
  status: string;
  notes: string | null;
}

interface ModuleWorkspaceProps {
  moduleNum: string;
  tenantId: number;
  companyId: number;
  onBack: () => void;
  onOpenParentApp: (appSlug: string) => void;
}

const NEXT_STATUS: Record<string, string | null> = {
  draft: 'submitted',
  submitted: 'approved',
  approved: 'completed',
  completed: null,
  cancelled: null,
};

export function ModuleWorkspace({
  moduleNum,
  tenantId,
  companyId,
  onBack,
  onOpenParentApp,
}: ModuleWorkspaceProps) {
  const qc = useQueryClient();
  const [title, setTitle] = useState('');
  const [counterparty, setCounterparty] = useState('');
  const [category, setCategory] = useState('');
  const [amount, setAmount] = useState('');
  const [quantity, setQuantity] = useState('1');
  const [targetDate, setTargetDate] = useState(new Date().toISOString().slice(0, 10));
  const [priority, setPriority] = useState('medium');
  const [notes, setNotes] = useState('');

  const [filterText, setFilterText] = useState('');
  const [filterStatus, setFilterStatus] = useState('ALL');
  const [filterPrio, setFilterPrio] = useState('ALL');
  const [viewMode, setViewMode] = useState<'table' | 'kanban'>('table');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const ctx = { tenantId, companyId };

  const query = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'module-records', moduleNum],
    queryFn: () =>
      apiRequest<{
        module: ModuleMeta;
        summary: {
          total_records: number;
          open_records: number;
          completed_records: number;
          total_amount: string;
        };
        data: ModuleRecordItem[];
      }>(`/api/v1/workspace/modules/${moduleNum}/records`, { context: ctx }),
  });

  const createRecord = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/modules/${moduleNum}/records`, {
        method: 'POST',
        context: ctx,
        body: {
          title,
          counterparty: counterparty || null,
          category: category || null,
          amount: Number(amount || 0),
          quantity: Number(quantity || 1),
          target_date: targetDate || null,
          priority,
          notes: notes || null,
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`Record created in Module #${moduleNum}.`);
      setTitle('');
      setCounterparty('');
      setCategory('');
      setAmount('');
      setNotes('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'module-records', moduleNum] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const advanceStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) =>
      apiRequest(`/api/v1/workspace/modules/${moduleNum}/records/${id}/status`, {
        method: 'POST',
        context: ctx,
        body: { status },
      }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'module-records', moduleNum] });
    },
  });

  const mod = query.data?.module;
  const summary = query.data?.summary;
  const records = (query.data?.data ?? []).filter((r) => {
    const matchStatus = filterStatus === 'ALL' || r.status === filterStatus;
    const matchPrio = filterPrio === 'ALL' || r.priority === filterPrio;
    const q = filterText.trim().toLowerCase();
    const matchQ =
      !q ||
      r.reference_code.toLowerCase().includes(q) ||
      r.title.toLowerCase().includes(q) ||
      (r.counterparty ?? '').toLowerCase().includes(q) ||
      (r.category ?? '').toLowerCase().includes(q);
    return matchStatus && matchPrio && matchQ;
  });

  function fillRealisticTemplate() {
    setTitle(`${mod?.name ?? `Module #${moduleNum}`} — Q1 Operational Review`);
    setCounterparty(`${(mod?.app_slug ?? 'Operations').toUpperCase()} Team`);
    setCategory(mod?.family?.split(',')[0] ?? 'Standard');
    setAmount('2500');
    setQuantity('1');
    setPriority('high');
    setNotes(`Auto-generated workflow entry for #${moduleNum} (${mod?.scope ?? 'Enterprise operations'}).`);
  }

  const completionPct =
    summary && summary.total_records > 0
      ? Math.round((summary.completed_records / summary.total_records) * 100)
      : 0;

  function exportCsv() {
    const headers = ['Reference', 'Title', 'Counterparty', 'Category', 'Amount', 'Quantity', 'Target Date', 'Priority', 'Status'];
    const rows = records.map((r) => [
      r.reference_code,
      `"${r.title.replace(/"/g, '""')}"`,
      `"${(r.counterparty ?? '').replace(/"/g, '""')}"`,
      `"${(r.category ?? '').replace(/"/g, '""')}"`,
      r.amount,
      r.quantity,
      r.target_date ?? '',
      r.priority,
      r.status,
    ]);
    const csv = [headers.join(','), ...rows.map((row) => row.join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `module-${moduleNum}-records.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  return (
    <div>
      <div className="card-header">
        <div>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 6 }}>
            <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} onClick={onBack}>
              <ArrowLeft size={14} /> All Modules
            </button>
            <span className="badge badge-active">Module #{moduleNum}</span>
            {mod && <span className="badge badge-muted">{mod.family}</span>}
          </div>
          <h2 className="card-title" style={{ fontSize: 20 }}>{mod?.name ?? `Module #${moduleNum}`}</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Scope: {mod?.scope ?? 'Loading...'}
          </p>
        </div>
        <div style={{ display: 'flex', gap: 8 }}>
          {mod && mod.app_slug !== 'platform-core' && (
            <button className="btn btn-outline" onClick={() => onOpenParentApp(mod.app_slug)}>
              Open {mod.app_slug} App
            </button>
          )}
          <button className="btn btn-outline" onClick={exportCsv}>
            <Download size={14} /> Export CSV
          </button>
        </div>
      </div>

      {mod && (
        <div
          className="card"
          style={{
            borderLeft: '4px solid var(--brand-red)',
            background: 'linear-gradient(135deg, rgba(224,0,0,0.03), rgba(15,23,42,0.02))',
            padding: '14px 16px',
            marginBottom: 14,
          }}
        >
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 12, flexWrap: 'wrap' }}>
            <div style={{ flex: '1 1 420px' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 6, fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.06em', color: 'var(--brand-red)', marginBottom: 4 }}>
                <Info size={14} /> What Module #{mod.num} ({mod.name}) Is Used For
              </div>
              <p style={{ margin: '0 0 6px', fontSize: 13.5, lineHeight: 1.5, color: 'var(--slate-800)' }}>
                <strong>Primary ERP Purpose:</strong> {mod.scope}. Use this operational workspace to log, track, approve, and audit structured records for <strong>{mod.name}</strong> with full multi-tenant isolation.
              </p>
              <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', fontSize: 12, color: 'var(--slate-600)' }}>
                <span>
                  <strong>Connected ERPs:</strong>{' '}
                  {mod.app_slug === 'platform-core'
                    ? 'Shared Platform Core foundation — powers ALL installed ERP packages'
                    : `Integrated with ${mod.app_slug.toUpperCase()} & cross-module workflows`}
                </span>
                <span>•</span>
                <span><strong>Workflow:</strong> Draft → Submitted → Approved → Completed</span>
              </div>
            </div>
            <button type="button" className="btn btn-teal" style={{ padding: '6px 12px', fontSize: 12, whiteSpace: 'nowrap' }} onClick={fillRealisticTemplate}>
              <Sparkles size={13} /> Load Example Entry
            </button>
          </div>
        </div>
      )}

      {summary && (
        <div className="kpi-grid">
          <div className="kpi-card">
            <div className="kpi-label">Total Records</div>
            <div className="kpi-value">{summary.total_records}</div>
          </div>
          <div className="kpi-card amber">
            <div className="kpi-label">Active / In-Workflow</div>
            <div className="kpi-value">{summary.open_records}</div>
          </div>
          <div className="kpi-card navy">
            <div className="kpi-label">Completed</div>
            <div className="kpi-value">{summary.completed_records}</div>
          </div>
          <div className="kpi-card indigo">
            <div className="kpi-label">Total Value</div>
            <div className="kpi-value">${Number(summary.total_amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
          </div>
        </div>
      )}

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="card">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14, flexWrap: 'wrap', gap: 8 }}>
          <h3 className="card-title" style={{ margin: 0 }}>Create New {mod?.name ?? 'Module'} Entry</h3>
          <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
            {summary && summary.total_records > 0 && (
              <span className="badge badge-active">Completion: {completionPct}%</span>
            )}
            <button type="button" className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} onClick={fillRealisticTemplate}>
              <Sparkles size={13} /> Auto-Fill Template
            </button>
          </div>
        </div>
        <form onSubmit={(e) => { e.preventDefault(); createRecord.mutate(); }} className="grid-3">
          <div>
            <label className="label">Title / Description</label>
            <input className="input" placeholder={`e.g. Q4 ${mod?.name ?? 'Record'}`} value={title} onChange={(e) => setTitle(e.target.value)} required />
          </div>
          <div>
            <label className="label">Party / Owner / Department</label>
            <input className="input" placeholder="e.g. Finance Ops / Vendor / Team" value={counterparty} onChange={(e) => setCounterparty(e.target.value)} />
          </div>
          <div>
            <label className="label">Category / Type</label>
            <input className="input" placeholder="e.g. Standard, CapEx, Policy" value={category} onChange={(e) => setCategory(e.target.value)} />
          </div>
          <div>
            <label className="label">Amount</label>
            <input className="input" type="number" step="0.01" min="0" placeholder="0.00" value={amount} onChange={(e) => setAmount(e.target.value)} />
          </div>
          <div>
            <label className="label">Quantity</label>
            <input className="input" type="number" step="0.01" min="0" value={quantity} onChange={(e) => setQuantity(e.target.value)} />
          </div>
          <div>
            <label className="label">Target Date</label>
            <input className="input" type="date" value={targetDate} onChange={(e) => setTargetDate(e.target.value)} />
          </div>
          <div>
            <label className="label">Priority</label>
            <select className="select" value={priority} onChange={(e) => setPriority(e.target.value)}>
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="critical">Critical</option>
            </select>
          </div>
          <div>
            <label className="label">Notes</label>
            <input className="input" placeholder="Optional details or audit reference" value={notes} onChange={(e) => setNotes(e.target.value)} />
          </div>
          <div style={{ display: 'flex', alignItems: 'flex-end' }}>
            <button className="btn btn-teal" type="submit" style={{ width: '100%' }} disabled={createRecord.isPending}>
              {createRecord.isPending ? 'Saving...' : 'Create Entry'}
            </button>
          </div>
        </form>
      </div>

      <div className="card">
        <div style={{ display: 'flex', gap: 10, marginBottom: 14, flexWrap: 'wrap' }}>
          <input
            className="input"
            style={{ flex: '1 1 240px' }}
            placeholder="Filter by ref, title, owner, or category..."
            value={filterText}
            onChange={(e) => setFilterText(e.target.value)}
          />
          <select className="select" style={{ width: 'auto' }} value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)}>
            <option value="ALL">All Statuses</option>
            <option value="draft">Draft</option>
            <option value="submitted">Submitted</option>
            <option value="approved">Approved</option>
            <option value="completed">Completed</option>
          </select>
          <select className="select" style={{ width: 'auto' }} value={filterPrio} onChange={(e) => setFilterPrio(e.target.value)}>
            <option value="ALL">All Priorities</option>
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
            <option value="critical">Critical</option>
          </select>
          <div style={{ display: 'flex', gap: 4 }}>
            <button className={`btn ${viewMode === 'table' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 10px', fontSize: 12 }} onClick={() => setViewMode('table')}>
              <Table2 size={14} /> Table
            </button>
            <button className={`btn ${viewMode === 'kanban' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 10px', fontSize: 12 }} onClick={() => setViewMode('kanban')}>
              <Kanban size={14} /> Kanban
            </button>
          </div>
        </div>

        {viewMode === 'kanban' ? (
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 12 }}>
            {(['draft', 'submitted', 'approved', 'completed'] as const).map((col) => {
              const colItems = records.filter((r) => r.status === col);
              return (
                <div key={col} style={{ background: 'var(--slate-50)', border: '1px solid var(--slate-200)', borderRadius: 12, padding: 10 }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
                    <strong style={{ fontSize: 12, textTransform: 'uppercase', letterSpacing: '0.06em', color: 'var(--slate-700)' }}>{col}</strong>
                    <span className="badge badge-muted">{colItems.length}</span>
                  </div>
                  <div style={{ display: 'grid', gap: 8 }}>
                    {colItems.map((r) => {
                      const next = NEXT_STATUS[r.status];
                      return (
                        <div key={r.id} style={{ background: '#ffffff', border: '1px solid var(--slate-200)', borderRadius: 10, padding: 10 }}>
                          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 }}>
                            <code style={{ fontSize: 11 }}>{r.reference_code}</code>
                            <span className={`badge ${r.priority === 'critical' || r.priority === 'high' ? 'badge-danger' : 'badge-muted'}`}>{r.priority}</span>
                          </div>
                          <div style={{ fontWeight: 700, fontSize: 13, marginBottom: 4 }}>{r.title}</div>
                          <div style={{ fontSize: 11.5, color: 'var(--slate-500)', marginBottom: 8 }}>
                            {r.counterparty || 'Unassigned'} • {r.currency} {Number(r.amount).toLocaleString()}
                          </div>
                          {next && (
                            <button className="btn btn-teal" style={{ width: '100%', padding: '4px 8px', fontSize: 11.5 }} onClick={() => advanceStatus.mutate({ id: r.id, status: next })}>
                              Move to {next} →
                            </button>
                          )}
                        </div>
                      );
                    })}
                    {colItems.length === 0 && <div style={{ fontSize: 12, color: 'var(--slate-400)', textAlign: 'center', padding: 12 }}>Empty</div>}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
        <table className="table">
          <thead>
            <tr>
              <th>Ref #</th>
              <th>Title</th>
              <th>Owner / Party</th>
              <th>Amount / Qty</th>
              <th>Target Date</th>
              <th>Priority</th>
              <th>Status</th>
              <th>Workflow Action</th>
            </tr>
          </thead>
          <tbody>
            {records.length === 0 ? (
              <tr>
                <td colSpan={8} style={{ textAlign: 'center', color: 'var(--slate-500)' }}>
                  No entries in #{moduleNum} {mod?.name} yet. Create your first entry above.
                </td>
              </tr>
            ) : (
              records.map((r) => {
                const next = NEXT_STATUS[r.status];
                return (
                  <tr key={r.id}>
                    <td><strong>{r.reference_code}</strong></td>
                    <td>
                      <strong>{r.title}</strong>
                      {r.category ? <div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{r.category}</div> : null}
                    </td>
                    <td>{r.counterparty ?? '—'}</td>
                    <td>{r.currency} {Number(r.amount).toFixed(2)} <span style={{ fontSize: 11, color: 'var(--slate-500)' }}>({Number(r.quantity)}x)</span></td>
                    <td>{r.target_date ?? '—'}</td>
                    <td style={{ textTransform: 'uppercase', fontSize: 11, fontWeight: 700 }}>{r.priority}</td>
                    <td>
                      <span className={`badge ${r.status === 'completed' ? 'badge-active' : r.status === 'draft' ? 'badge-muted' : 'badge-warn'}`}>
                        {r.status}
                      </span>
                    </td>
                    <td>
                      {next ? (
                        <button
                          className="btn btn-primary"
                          style={{ padding: '4px 10px', fontSize: 12 }}
                          onClick={() => advanceStatus.mutate({ id: r.id, status: next })}
                        >
                          Mark {next} →
                        </button>
                      ) : (
                        <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>Done</span>
                      )}
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
        )}
      </div>
    </div>
  );
}
