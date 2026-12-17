import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Bin {
  id: number;
  code: string;
  name: string;
}

interface Item {
  id: number;
  sku: string;
  name: string;
  uom: string;
  unit_cost: string;
  currency: string;
  on_hand_qty: string;
}

interface StockMove {
  id: number;
  move_type: string;
  quantity_delta: string;
  unit_cost: string;
  reference: string | null;
  occurred_at: string;
  item: { id: number; sku: string; name: string } | null;
  bin: { id: number; code: string; name: string } | null;
}

interface PurchaseOrder {
  id: number;
  po_number: string;
  supplier_name: string;
  quantity: string;
  unit_cost: string;
  total_cost: string;
  currency: string;
  status: string;
  item: { id: number; sku: string; name: string } | null;
}

export default function InventoryApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'items' | 'moves' | 'procurement'>('items');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  // Item form
  const [sku, setSku] = useState('');
  const [itemName, setItemName] = useState('');
  const [unitCost, setUnitCost] = useState('');

  // Stock move form
  const [moveItemId, setMoveItemId] = useState('');
  const [moveBinId, setMoveBinId] = useState('');
  const [moveType, setMoveType] = useState<'receive' | 'issue'>('receive');
  const [moveQty, setMoveQty] = useState('');

  // PO form
  const [supplier, setSupplier] = useState('');
  const [poItemId, setPoItemId] = useState('');
  const [poBinId, setPoBinId] = useState('');
  const [poQty, setPoQty] = useState('');
  const [poUnitCost, setPoUnitCost] = useState('');

  const ctx = { tenantId, companyId };

  const binsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'inventory', 'bins'],
    queryFn: () => apiRequest<{ data: Bin[] }>('/api/v1/inventory/bins', { context: ctx }),
  });

  const itemsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'inventory', 'items'],
    queryFn: () => apiRequest<{ data: Item[] }>('/api/v1/inventory/items', { context: ctx }),
  });

  const movesQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'inventory', 'moves'],
    queryFn: () => apiRequest<{ data: StockMove[] }>('/api/v1/inventory/stock-moves', { context: ctx }),
  });

  const poQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'inventory', 'pos'],
    queryFn: () => apiRequest<{ data: PurchaseOrder[] }>('/api/v1/inventory/purchase-orders', { context: ctx }),
  });

  const createItem = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/inventory/items', {
        method: 'POST',
        context: ctx,
        body: { sku, name: itemName, unit_cost: Number(unitCost) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`Item ${sku} created.`);
      setSku('');
      setItemName('');
      setUnitCost('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'inventory'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const recordMove = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/inventory/stock-moves', {
        method: 'POST',
        context: ctx,
        body: {
          item_id: Number(moveItemId),
          bin_id: Number(moveBinId),
          move_type: moveType,
          quantity: Number(moveQty),
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Stock movement recorded in ledger.');
      setMoveQty('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'inventory'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createPo = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/inventory/purchase-orders', {
        method: 'POST',
        context: ctx,
        body: {
          supplier_name: supplier,
          item_id: Number(poItemId),
          bin_id: Number(poBinId),
          quantity: Number(poQty),
          unit_cost: Number(poUnitCost),
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Purchase Order created.');
      setSupplier('');
      setPoQty('');
      setPoUnitCost('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'inventory'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const receivePo = useMutation({
    mutationFn: (id: number) =>
      apiRequest(`/api/v1/inventory/purchase-orders/${id}/receive`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null);
      setSuccess('Goods received! Stock ledger updated and inventory.goods.received.v1 recorded in Outbox.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'inventory'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const dispatchOutbox = useMutation({
    mutationFn: () =>
      apiRequest<{ stats: { dispatched: number } }>('/api/v1/outbox/dispatch', {
        method: 'POST',
        context: ctx,
      }),
    onSuccess: (res) => {
      setError(null);
      setSuccess(`Outbox dispatched: ${res.stats.dispatched} event(s) delivered.`);
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const bins = binsQuery.data?.data ?? [];
  const items = itemsQuery.data?.data ?? [];
  const moves = movesQuery.data?.data ?? [];
  const pos = poQuery.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Inventory & Procurement</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Movement-ledger stock authority with non-negative availability enforcement and Purchase Order GRN.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => dispatchOutbox.mutate()} disabled={dispatchOutbox.isPending}>
          Dispatch Outbox Events
        </button>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'items' ? 'active' : ''}`} onClick={() => setTab('items')}>
          Items & Balances ({items.length})
        </button>
        <button className={`tab-btn ${tab === 'moves' ? 'active' : ''}`} onClick={() => setTab('moves')}>
          Stock Ledger ({moves.length})
        </button>
        <button className={`tab-btn ${tab === 'procurement' ? 'active' : ''}`} onClick={() => setTab('procurement')}>
          Purchase Orders ({pos.length})
        </button>
      </div>

      {tab === 'items' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Add Inventory SKU</h3>
            <form onSubmit={(e) => { e.preventDefault(); createItem.mutate(); }} className="grid-3">
              <div>
                <label className="label">SKU</label>
                <input className="input" placeholder="LAPTOP-PRO-15" value={sku} onChange={(e) => setSku(e.target.value)} required />
              </div>
              <div>
                <label className="label">Item Name</label>
                <input className="input" placeholder="Workstation Laptop 15in" value={itemName} onChange={(e) => setItemName(e.target.value)} required />
              </div>
              <div>
                <label className="label">Unit Cost</label>
                <input className="input" type="number" step="0.01" min="0" placeholder="1200" value={unitCost} onChange={(e) => setUnitCost(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit">Create SKU</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>SKU</th><th>Name</th><th>UOM</th><th>Unit Cost</th><th>On Hand</th></tr></thead>
              <tbody>
                {items.map((i) => (
                  <tr key={i.id}>
                    <td><strong>{i.sku}</strong></td>
                    <td>{i.name}</td>
                    <td>{i.uom}</td>
                    <td>{i.currency} {Number(i.unit_cost).toFixed(2)}</td>
                    <td><strong>{Number(i.on_hand_qty).toFixed(2)}</strong></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'moves' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); recordMove.mutate(); }} className="grid-3">
              <div>
                <label className="label">Item</label>
                <select className="select" value={moveItemId} onChange={(e) => setMoveItemId(e.target.value)} required>
                  <option value="">Select item...</option>
                  {items.map((i) => <option key={i.id} value={i.id}>{i.sku} — {i.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Warehouse Bin</label>
                <select className="select" value={moveBinId} onChange={(e) => setMoveBinId(e.target.value)} required>
                  <option value="">Select bin...</option>
                  {bins.map((b) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Move Type</label>
                <select className="select" value={moveType} onChange={(e) => setMoveType(e.target.value as 'receive' | 'issue')}>
                  <option value="receive">Receive (+)</option>
                  <option value="issue">Issue (-)</option>
                </select>
              </div>
              <div>
                <label className="label">Quantity</label>
                <input className="input" type="number" step="0.01" min="0.01" value={moveQty} onChange={(e) => setMoveQty(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-primary" type="submit">Record Movement</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Item</th><th>Bin</th><th>Type</th><th>Delta</th><th>Reference</th></tr></thead>
              <tbody>
                {moves.map((m) => (
                  <tr key={m.id}>
                    <td><strong>{m.item?.sku}</strong> {m.item?.name}</td>
                    <td>{m.bin?.code}</td>
                    <td><span className={`badge ${m.move_type === 'receive' ? 'badge-active' : 'badge-warn'}`}>{m.move_type}</span></td>
                    <td>{Number(m.quantity_delta).toFixed(2)}</td>
                    <td>{m.reference ?? '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'procurement' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createPo.mutate(); }} className="grid-3">
              <div>
                <label className="label">Supplier Name</label>
                <input className="input" placeholder="Global Hardware Ltd" value={supplier} onChange={(e) => setSupplier(e.target.value)} required />
              </div>
              <div>
                <label className="label">Item</label>
                <select className="select" value={poItemId} onChange={(e) => setPoItemId(e.target.value)} required>
                  <option value="">Select item...</option>
                  {items.map((i) => <option key={i.id} value={i.id}>{i.sku} — {i.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Destination Bin</label>
                <select className="select" value={poBinId} onChange={(e) => setPoBinId(e.target.value)} required>
                  <option value="">Select bin...</option>
                  {bins.map((b) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Quantity</label>
                <input className="input" type="number" step="0.01" min="0.01" value={poQty} onChange={(e) => setPoQty(e.target.value)} required />
              </div>
              <div>
                <label className="label">Unit Cost</label>
                <input className="input" type="number" step="0.01" min="0" value={poUnitCost} onChange={(e) => setPoUnitCost(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit">Create Purchase Order</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>PO #</th><th>Supplier</th><th>Item</th><th>Qty</th><th>Total Cost</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {pos.map((po) => (
                  <tr key={po.id}>
                    <td><strong>{po.po_number}</strong></td>
                    <td>{po.supplier_name}</td>
                    <td>{po.item?.sku}</td>
                    <td>{Number(po.quantity).toFixed(2)}</td>
                    <td>{po.currency} {Number(po.total_cost).toFixed(2)}</td>
                    <td><span className={`badge ${po.status === 'received' ? 'badge-active' : 'badge-warn'}`}>{po.status}</span></td>
                    <td>
                      {po.status !== 'received' && (
                        <button className="btn btn-primary" onClick={() => receivePo.mutate(po.id)}>Receive Goods (GRN)</button>
                      )}
                    </td>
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
