import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Asset {
  id: number;
  asset_tag: string;
  name: string;
  category: string;
  acquisition_cost: string;
  accumulated_depreciation: string;
  annual_depreciation_rate: string;
  currency: string;
  status: string;
}

interface BiSummary {
  active_apps_count: number;
  assets_count: number;
  assets_net_book_value: string;
  open_compliance_items: number;
  active_workflow_rules: number;
  audit_events_count: number;
  outbox_events_published: number;
}

export default function AssetsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const [tag, setTag] = useState('');
  const [name, setName] = useState('');
  const [cost, setCost] = useState('');

  const ctx = { tenantId, companyId };

  const assetsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'assets', 'register'],
    queryFn: () => apiRequest<{ data: Asset[] }>('/api/v1/assets/register', { context: ctx }),
  });

  const biQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'assets', 'bi'],
    queryFn: () => apiRequest<{ data: BiSummary }>('/api/v1/assets/bi-summary', { context: ctx }),
  });

  const createAsset = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/assets/register', {
        method: 'POST',
        context: ctx,
        body: { asset_tag: tag, name, acquisition_cost: Number(cost) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`Asset ${tag} capitalized.`);
      setTag('');
      setName('');
      setCost('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'assets'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const depreciate = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/assets/register/${id}/depreciate`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null);
      setSuccess('Monthly depreciation posted & assets.depreciation.posted.v1 recorded in Outbox.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'assets'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const bi = biQuery.data?.data;
  const assets = assetsQuery.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Enterprise Assets, GRC & Executive BI</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Fixed asset register, depreciation Outbox posting, compliance, workflow rules, and tenant BI KPIs.
          </p>
        </div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      {bi && (
        <div className="grid-3" style={{ marginBottom: 20 }}>
          <div className="card" style={{ marginBottom: 0 }}>
            <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>Active Apps</div>
            <div style={{ fontSize: 26, fontWeight: 700, color: 'var(--navy-900)' }}>{bi.active_apps_count}</div>
          </div>
          <div className="card" style={{ marginBottom: 0 }}>
            <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>Assets Net Book Value</div>
            <div style={{ fontSize: 26, fontWeight: 700, color: 'var(--teal-600)' }}>${bi.assets_net_book_value}</div>
          </div>
          <div className="card" style={{ marginBottom: 0 }}>
            <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>Outbox Published / Audit Events</div>
            <div style={{ fontSize: 26, fontWeight: 700, color: 'var(--navy-900)' }}>{bi.outbox_events_published} / {bi.audit_events_count}</div>
          </div>
        </div>
      )}

      <div className="card">
        <h3 className="card-title" style={{ marginBottom: 14 }}>Capitalize Enterprise Asset</h3>
        <form onSubmit={(e) => { e.preventDefault(); createAsset.mutate(); }} className="grid-3">
          <div><label className="label">Asset Tag</label><input className="input" placeholder="AST-CNC-01" value={tag} onChange={(e) => setTag(e.target.value)} required /></div>
          <div><label className="label">Asset Name</label><input className="input" placeholder="CNC Milling Machine" value={name} onChange={(e) => setName(e.target.value)} required /></div>
          <div><label className="label">Acquisition Cost</label><input className="input" type="number" min="1" value={cost} onChange={(e) => setCost(e.target.value)} required /></div>
          <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Register Asset</button></div>
        </form>
      </div>

      <div className="card">
        <table className="table">
          <thead><tr><th>Tag</th><th>Name</th><th>Cost</th><th>Accum. Depr.</th><th>Net Book</th><th>Action</th></tr></thead>
          <tbody>
            {assets.map((a) => (
              <tr key={a.id}>
                <td><strong>{a.asset_tag}</strong></td>
                <td>{a.name}</td>
                <td>{a.currency} {Number(a.acquisition_cost).toFixed(2)}</td>
                <td>{Number(a.accumulated_depreciation).toFixed(2)}</td>
                <td><strong>{(Number(a.acquisition_cost) - Number(a.accumulated_depreciation)).toFixed(2)}</strong></td>
                <td><button className="btn btn-primary" onClick={() => depreciate.mutate(a.id)}>Post Monthly Depr.</button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
