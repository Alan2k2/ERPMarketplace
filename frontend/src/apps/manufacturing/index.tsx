import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Bom {
  id: number;
  bom_code: string;
  product_name: string;
  revision: string;
  standard_cost: string;
  currency: string;
}

interface WorkOrder {
  id: number;
  wo_number: string;
  planned_qty: string;
  produced_qty: string;
  scrap_qty: string;
  status: string;
  inspections_count: number;
  bom: { id: number; bom_code: string; product_name: string } | null;
}

export default function ManufacturingApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'work-orders' | 'boms'>('work-orders');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const [bomCode, setBomCode] = useState('');
  const [productName, setProductName] = useState('');
  const [stdCost, setStdCost] = useState('');

  const [woBomId, setWoBomId] = useState('');
  const [plannedQty, setPlannedQty] = useState('');

  const ctx = { tenantId, companyId };

  const bomsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'manufacturing', 'boms'],
    queryFn: () => apiRequest<{ data: Bom[] }>('/api/v1/manufacturing/boms', { context: ctx }),
  });

  const woQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'manufacturing', 'work-orders'],
    queryFn: () => apiRequest<{ data: WorkOrder[] }>('/api/v1/manufacturing/work-orders', { context: ctx }),
  });

  const createBom = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/manufacturing/boms', {
        method: 'POST',
        context: ctx,
        body: { bom_code: bomCode, product_name: productName, standard_cost: Number(stdCost) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`BOM ${bomCode} created.`);
      setBomCode('');
      setProductName('');
      setStdCost('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'manufacturing'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createWo = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/manufacturing/work-orders', {
        method: 'POST',
        context: ctx,
        body: { bom_id: Number(woBomId), planned_qty: Number(plannedQty) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Work order released to shop floor.');
      setPlannedQty('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'manufacturing'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const completeWo = useMutation({
    mutationFn: (wo: WorkOrder) =>
      apiRequest(`/api/v1/manufacturing/work-orders/${wo.id}/complete`, {
        method: 'POST',
        context: ctx,
        body: { produced_qty: Number(wo.planned_qty), scrap_qty: 0, qc_result: 'passed' },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Work order completed with QMS Pass & Outbox event recorded.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'manufacturing'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const boms = bomsQuery.data?.data ?? [];
  const orders = woQuery.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Manufacturing & QMS</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Bill of Materials (BOM), shop-floor work orders, and quality inspections.
          </p>
        </div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'work-orders' ? 'active' : ''}`} onClick={() => setTab('work-orders')}>
          Work Orders ({orders.length})
        </button>
        <button className={`tab-btn ${tab === 'boms' ? 'active' : ''}`} onClick={() => setTab('boms')}>
          Bill of Materials ({boms.length})
        </button>
      </div>

      {tab === 'work-orders' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createWo.mutate(); }} className="grid-3">
              <div>
                <label className="label">BOM</label>
                <select className="select" value={woBomId} onChange={(e) => setWoBomId(e.target.value)} required>
                  <option value="">Select BOM...</option>
                  {boms.map((b) => <option key={b.id} value={b.id}>{b.bom_code} — {b.product_name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Planned Quantity</label>
                <input className="input" type="number" step="1" min="1" value={plannedQty} onChange={(e) => setPlannedQty(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit">Release Work Order</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>WO #</th><th>Product</th><th>Planned</th><th>Produced</th><th>QC Checks</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {orders.map((wo) => (
                  <tr key={wo.id}>
                    <td><strong>{wo.wo_number}</strong></td>
                    <td>{wo.bom?.product_name ?? '—'}</td>
                    <td>{Number(wo.planned_qty).toFixed(0)}</td>
                    <td>{Number(wo.produced_qty).toFixed(0)}</td>
                    <td>{wo.inspections_count}</td>
                    <td><span className={`badge ${wo.status === 'completed' ? 'badge-active' : 'badge-warn'}`}>{wo.status}</span></td>
                    <td>
                      {wo.status !== 'completed' && (
                        <button className="btn btn-primary" onClick={() => completeWo.mutate(wo)}>Complete + QC Pass</button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'boms' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createBom.mutate(); }} className="grid-3">
              <div>
                <label className="label">BOM Code</label>
                <input className="input" placeholder="BOM-MOTOR-01" value={bomCode} onChange={(e) => setBomCode(e.target.value)} required />
              </div>
              <div>
                <label className="label">Product Name</label>
                <input className="input" placeholder="Industrial Drive Motor" value={productName} onChange={(e) => setProductName(e.target.value)} required />
              </div>
              <div>
                <label className="label">Standard Cost</label>
                <input className="input" type="number" step="0.01" min="0" value={stdCost} onChange={(e) => setStdCost(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-primary" type="submit">Create BOM</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Code</th><th>Product</th><th>Revision</th><th>Standard Cost</th></tr></thead>
              <tbody>
                {boms.map((b) => (
                  <tr key={b.id}>
                    <td><strong>{b.bom_code}</strong></td>
                    <td>{b.product_name}</td>
                    <td>{b.revision}</td>
                    <td>{b.currency} {Number(b.standard_cost).toFixed(2)}</td>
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
