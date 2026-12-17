import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function LogisticsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [origin, setOrigin] = useState(''); const [dest, setDest] = useState(''); const [cost, setCost] = useState('');
  const [plate, setPlate] = useState(''); const [model, setModel] = useState(''); const [driver, setDriver] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'logistics'],
    queryFn: () => apiRequest<{
      vehicles: Array<{ id: number; plate_number: string; model_name: string; driver_name: string | null; status: string }>;
      shipments: Array<{ id: number; tracking_number: string; origin: string; destination: string; freight_cost: string; status: string }>;
    }>('/api/v1/logistics/overview', { context: ctx }),
  });

  const addShp = useMutation({
    mutationFn: () => apiRequest('/api/v1/logistics/shipments', { method: 'POST', context: ctx, body: { origin, destination: dest, freight_cost: Number(cost || 0) } }),
    onSuccess: () => { setOrigin(''); setDest(''); setCost(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'logistics'] }); },
  });

  const updateShp = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/logistics/shipments/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'logistics'] }),
  });

  const addVeh = useMutation({
    mutationFn: () => apiRequest('/api/v1/logistics/vehicles', { method: 'POST', context: ctx, body: { plate_number: plate, model_name: model, driver_name: driver || null } }),
    onSuccess: () => { setPlate(''); setModel(''); setDriver(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'logistics'] }); },
  });

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Fleet & Logistics (TMS)</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Shipment dispatch, freight routing, fleet registry, and Proof of Delivery (POD).</p></div></div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Book Shipment</h3>
          <form onSubmit={(e) => { e.preventDefault(); addShp.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <div><label className="label">Origin</label><input className="input" placeholder="Mumbai Port" value={origin} onChange={(e) => setOrigin(e.target.value)} required /></div>
            <div><label className="label">Destination</label><input className="input" placeholder="Delhi Hub" value={dest} onChange={(e) => setDest(e.target.value)} required /></div>
            <div><label className="label">Freight Cost</label><input className="input" type="number" value={cost} onChange={(e) => setCost(e.target.value)} /></div>
            <div><button className="btn btn-teal" type="submit">Dispatch Shipment</button></div>
          </form>
          <table className="table"><thead><tr><th>Tracking #</th><th>Route</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.shipments ?? []).map((s) => (
              <tr key={s.id}><td><strong>{s.tracking_number}</strong></td><td>{s.origin} → {s.destination}</td><td><span className={`badge ${s.status === 'delivered' ? 'badge-active' : 'badge-warn'}`}>{s.status}</span></td><td>{s.status !== 'delivered' && <button className="btn btn-primary" onClick={() => updateShp.mutate({ id: s.id, status: s.status === 'booked' ? 'dispatched' : 'delivered' })}>{s.status === 'booked' ? 'Dispatch' : 'Confirm POD'}</button>}</td></tr>
            ))}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Fleet Vehicles</h3>
          <form onSubmit={(e) => { e.preventDefault(); addVeh.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <div><label className="label">Plate #</label><input className="input" placeholder="KL-07-AB-1234" value={plate} onChange={(e) => setPlate(e.target.value)} required /></div>
            <div><label className="label">Model</label><input className="input" placeholder="Volvo FH16" value={model} onChange={(e) => setModel(e.target.value)} required /></div>
            <div><label className="label">Driver</label><input className="input" value={driver} onChange={(e) => setDriver(e.target.value)} /></div>
            <div><button className="btn btn-primary" type="submit">Register Vehicle</button></div>
          </form>
          <table className="table"><thead><tr><th>Plate</th><th>Model</th><th>Driver</th><th>Status</th></tr></thead><tbody>
            {(q.data?.vehicles ?? []).map((v) => <tr key={v.id}><td><strong>{v.plate_number}</strong></td><td>{v.model_name}</td><td>{v.driver_name ?? '—'}</td><td><span className="badge badge-active">{v.status}</span></td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
