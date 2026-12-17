import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function FacilityApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [visName, setVisName] = useState(''); const [host, setHost] = useState('');
  const [space, setSpace] = useState(''); const [bookedBy, setBookedBy] = useState(''); const [bDate, setBDate] = useState(new Date().toISOString().slice(0, 10));

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'facility'],
    queryFn: () => apiRequest<{
      visitors: Array<{ id: number; pass_code: string; visitor_name: string; host_name: string | null; status: string }>;
      bookings: Array<{ id: number; space_name: string; booked_by: string; booking_date: string; slot: string }>;
    }>('/api/v1/facility/overview', { context: ctx }),
  });

  const checkIn = useMutation({
    mutationFn: () => apiRequest('/api/v1/facility/visitors', { method: 'POST', context: ctx, body: { visitor_name: visName, host_name: host || null } }),
    onSuccess: () => { setVisName(''); setHost(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'facility'] }); },
  });

  const checkOut = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/facility/visitors/${id}/checkout`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'facility'] }),
  });

  const addBooking = useMutation({
    mutationFn: () => apiRequest('/api/v1/facility/bookings', { method: 'POST', context: ctx, body: { space_name: space, booked_by: bookedBy, booking_date: bDate } }),
    onSuccess: () => { setSpace(''); setBookedBy(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'facility'] }); },
  });

  const cancelBooking = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/facility/bookings/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'facility'] }),
  });

  const onSite = (q.data?.visitors ?? []).filter((v) => v.status === 'checked_in').length;

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Facility, Visitors & Space Booking</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Visitor gate passes, check-in/out logs, and meeting room / desk reservations.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Visitors Currently On-Site</div><div className="kpi-value">{onSite}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Space Reservations</div><div className="kpi-value">{(q.data?.bookings ?? []).length}</div></div>
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Visitor Passes</h3>
          <form onSubmit={(e) => { e.preventDefault(); checkIn.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Visitor Name" value={visName} onChange={(e) => setVisName(e.target.value)} required />
            <input className="input" placeholder="Host Employee" value={host} onChange={(e) => setHost(e.target.value)} />
            <button className="btn btn-teal" type="submit">Issue Pass</button>
          </form>
          <table className="table"><thead><tr><th>Pass</th><th>Visitor</th><th>Host</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {(q.data?.visitors ?? []).map((v) => <tr key={v.id}><td><strong>{v.pass_code}</strong></td><td>{v.visitor_name}</td><td>{v.host_name ?? '—'}</td><td><span className={`badge ${v.status === 'checked_in' ? 'badge-active' : 'badge-muted'}`}>{v.status}</span></td><td>{v.status === 'checked_in' && <button className="btn btn-outline" onClick={() => checkOut.mutate(v.id)}>Check Out</button>}</td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Space & Room Bookings</h3>
          <form onSubmit={(e) => { e.preventDefault(); addBooking.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Boardroom A" value={space} onChange={(e) => setSpace(e.target.value)} required />
            <input className="input" placeholder="Booked By" value={bookedBy} onChange={(e) => setBookedBy(e.target.value)} required />
            <input className="input" type="date" value={bDate} onChange={(e) => setBDate(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Reserve Space</button>
          </form>
          <table className="table"><thead><tr><th>Space</th><th>Booked By</th><th>Date</th><th>Slot</th><th>Action</th></tr></thead><tbody>
            {(q.data?.bookings ?? []).map((b) => <tr key={b.id}><td><strong>{b.space_name}</strong></td><td>{b.booked_by}</td><td>{b.booking_date}</td><td>{b.slot}</td><td><button className="btn btn-danger" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => cancelBooking.mutate(b.id)}>Cancel</button></td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
