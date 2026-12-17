import { useEffect, useState } from 'react';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Room { id: number; room_number: string; room_type: string; floor?: string; nightly_rate: number | string; housekeeping_status: string; occupancy_status: string; }
interface Reservation { id: number; booking_code: string; room_id: number; room_number?: string; guest_name: string; check_in_date: string; nights: number; total_amount: number | string; status: string; }
interface FolioCharge { id: number; folio_code: string; reservation_id: number; booking_code?: string; guest_name?: string; category: string; description: string; amount: number | string; status: string; }
interface OverviewData { rooms: Room[]; reservations: Reservation[]; folios?: FolioCharge[]; kpis: { total_rooms: number; occupied_rooms: number; occupancy_rate: number; dirty_rooms: number; active_reservations: number; total_revenue: number; open_folio_balance?: number }; }

export default function HospitalityApp({ tenantId, companyId }: ProductAppProps) {
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'reservations' | 'rooms' | 'folios'>('reservations');
  const [data, setData] = useState<OverviewData>({ rooms: [], reservations: [], folios: [], kpis: { total_rooms: 0, occupied_rooms: 0, occupancy_rate: 0, dirty_rooms: 0, active_reservations: 0, total_revenue: 0, open_folio_balance: 0 } });
  const [msg, setMsg] = useState<string | null>(null);

  const [rNum, setRNum] = useState('');
  const [rType, setRType] = useState('deluxe');
  const [rFloor, setRFloor] = useState('3F');
  const [rRate, setRRate] = useState('180');

  const [bRoomId, setBRoomId] = useState('');
  const [bGuest, setBGuest] = useState('');
  const [bDate, setBDate] = useState(new Date().toISOString().slice(0, 10));
  const [bNights, setBNights] = useState('2');
  const [fResId, setFResId] = useState('');
  const [fCat, setFCat] = useState('restaurant');
  const [fDesc, setFDesc] = useState('');
  const [fAmt, setFAmt] = useState('65');

  const load = async () => {
    const res = await apiRequest<{ data: OverviewData }>('/api/v1/hospitality/overview', { context: ctx });
    setData(res.data);
    if (!bRoomId && res.data.rooms.length > 0) setBRoomId(String(res.data.rooms[0].id));
    if (!fResId && res.data.reservations.length > 0) setFResId(String(res.data.reservations[0].id));
  };

  useEffect(() => { load().catch(() => {}); }, [companyId]);

  const addRoom = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!rNum.trim()) return;
    await apiRequest('/api/v1/hospitality/rooms', {
      method: 'POST',
      context: ctx,
      body: { room_number: rNum, room_type: rType, floor: rFloor, nightly_rate: Number(rRate) },
    });
    setRNum('');
    setMsg('Room added to PMS inventory.');
    await load();
  };

  const setHousekeeping = async (id: number, housekeeping_status: string) => {
    await apiRequest(`/api/v1/hospitality/rooms/${id}/housekeeping`, {
      method: 'POST',
      context: ctx,
      body: { housekeeping_status },
    });
    setMsg(`Housekeeping status updated to ${housekeeping_status}.`);
    await load();
  };

  const addReservation = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!bRoomId || !bGuest.trim()) return;
    await apiRequest('/api/v1/hospitality/reservations', {
      method: 'POST',
      context: ctx,
      body: { room_id: Number(bRoomId), guest_name: bGuest, check_in_date: bDate, nights: Number(bNights) },
    });
    setBGuest('');
    setMsg('Guest reservation confirmed.');
    await load();
  };

  const setResStatus = async (id: number, status: string) => {
    await apiRequest(`/api/v1/hospitality/reservations/${id}/status`, {
      method: 'POST',
      context: ctx,
      body: { status },
    });
    setMsg(status === 'checked_out' ? 'Guest checked out — room flagged dirty for housekeeping.' : `Reservation marked ${status}.`);
    await load();
  };

  const addFolio = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!fResId || !fDesc.trim()) return;
    await apiRequest('/api/v1/hospitality/folios', {
      method: 'POST', context: ctx,
      body: { reservation_id: Number(fResId), category: fCat, description: fDesc, amount: Number(fAmt) },
    });
    setFDesc('');
    setMsg('Folio charge posted to guest bill.');
    await load();
  };

  const settleFolio = async (id: number) => {
    await apiRequest(`/api/v1/hospitality/folios/${id}/settle`, { method: 'POST', context: ctx });
    setMsg('Folio charge settled.');
    await load();
  };

  const exportCsv = () => {
    const rows = [
      ['Booking', 'Guest', 'Room', 'Check-In', 'Nights', 'Total', 'Status'],
      ...data.reservations.map((r) => [r.booking_code, r.guest_name, r.room_number || '', r.check_in_date, String(r.nights), String(r.total_amount), r.status]),
    ];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'boltoni-hospitality-reservations.csv';
    a.click();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Hospitality & Hotel PMS</h2>
          <p className="text-sm text-slate-500">Room inventory, guest reservations, front-desk check-in/out, and automated housekeeping dispatch.</p>
        </div>
        <button onClick={exportCsv} className="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
          Export Reservations CSV
        </button>
      </div>

      {msg && <div className="px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{msg}</div>}

      <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Occupancy Rate</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.occupancy_rate}% ({data.kpis.occupied_rooms}/{data.kpis.total_rooms})</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Dirty Rooms (HK)</div>
          <div className="text-2xl font-bold text-amber-600 mt-1">{data.kpis.dirty_rooms}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Active Bookings</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.active_reservations}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Room Revenue</div>
          <div className="text-2xl font-bold text-emerald-600 mt-1">${data.kpis.total_revenue.toLocaleString()}</div>
        </div>
      </div>

      <div className="flex gap-2 border-b border-slate-200 pb-2">
        <button onClick={() => setTab('reservations')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'reservations' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Front Desk & Reservations
        </button>
        <button onClick={() => setTab('rooms')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'rooms' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Rooms & Housekeeping
        </button>
        <button onClick={() => setTab('folios')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'folios' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Guest Folio & Room Service
        </button>
      </div>

      {tab === 'reservations' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addReservation} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">New Reservation</h3>
            <select value={bRoomId} onChange={(e) => setBRoomId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select room...</option>
              {data.rooms.map((r) => <option key={r.id} value={r.id}>Room {r.room_number} ({r.room_type}) — ${Number(r.nightly_rate)}/nt</option>)}
            </select>
            <input value={bGuest} onChange={(e) => setBGuest(e.target.value)} placeholder="Guest full name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <div className="grid grid-cols-2 gap-2">
              <input type="date" value={bDate} onChange={(e) => setBDate(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
              <input type="number" min={1} value={bNights} onChange={(e) => setBNights(e.target.value)} placeholder="Nights" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            </div>
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Confirm Booking</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Booking</th><th className="p-3">Guest</th><th className="p-3">Room</th><th className="p-3">Total</th><th className="p-3">Status</th><th className="p-3">Actions</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.reservations.map((r) => (
                  <tr key={r.id}>
                    <td className="p-3 font-mono text-xs">{r.booking_code}</td>
                    <td className="p-3 font-medium">{r.guest_name}</td>
                    <td className="p-3">#{r.room_number || r.room_id} ({r.nights}n)</td>
                    <td className="p-3 font-semibold">${Number(r.total_amount).toLocaleString()}</td>
                    <td className="p-3"><span className="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{r.status}</span></td>
                    <td className="p-3 space-x-1">
                      {r.status === 'confirmed' && <button onClick={() => setResStatus(r.id, 'checked_in')} className="px-2 py-1 text-xs rounded bg-blue-600 text-white">Check-In</button>}
                      {r.status === 'checked_in' && <button onClick={() => setResStatus(r.id, 'checked_out')} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Check-Out</button>}
                    </td>
                  </tr>
                ))}
                {data.reservations.length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No reservations yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'rooms' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addRoom} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Add Room</h3>
            <input value={rNum} onChange={(e) => setRNum(e.target.value)} placeholder="Room number (e.g. 305)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <div className="grid grid-cols-2 gap-2">
              <select value={rType} onChange={(e) => setRType(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <option value="standard">Standard</option>
                <option value="deluxe">Deluxe</option>
                <option value="suite">Suite</option>
                <option value="penthouse">Penthouse</option>
              </select>
              <input value={rFloor} onChange={(e) => setRFloor(e.target.value)} placeholder="Floor" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            </div>
            <input type="number" step="0.01" value={rRate} onChange={(e) => setRRate(e.target.value)} placeholder="Nightly rate ($)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Add Room</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Room</th><th className="p-3">Type</th><th className="p-3">Rate</th><th className="p-3">Occupancy</th><th className="p-3">Housekeeping</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.rooms.map((rm) => (
                  <tr key={rm.id}>
                    <td className="p-3 font-semibold">{rm.room_number}</td>
                    <td className="p-3 capitalize text-slate-600">{rm.room_type}</td>
                    <td className="p-3">${Number(rm.nightly_rate).toLocaleString()}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${rm.occupancy_status === 'occupied' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'}`}>{rm.occupancy_status}</span></td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${rm.housekeeping_status === 'dirty' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'}`}>{rm.housekeeping_status}</span></td>
                    <td className="p-3 space-x-1">
                      {rm.housekeeping_status !== 'clean' && <button onClick={() => setHousekeeping(rm.id, 'clean')} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Mark Clean</button>}
                      {rm.housekeeping_status === 'clean' && <button onClick={() => setHousekeeping(rm.id, 'dirty')} className="px-2 py-1 text-xs rounded bg-amber-600 text-white">Flag Dirty</button>}
                    </td>
                  </tr>
                ))}
                {data.rooms.length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No rooms configured yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'folios' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addFolio} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Post Folio Charge</h3>
            <select value={fResId} onChange={(e) => setFResId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select reservation...</option>
              {data.reservations.map((r) => <option key={r.id} value={r.id}>{r.booking_code} — {r.guest_name}</option>)}
            </select>
            <select value={fCat} onChange={(e) => setFCat(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
              <option value="restaurant">Restaurant / Room Service</option><option value="spa">Spa & Wellness</option><option value="minibar">Minibar</option><option value="laundry">Laundry</option>
            </select>
            <input value={fDesc} onChange={(e) => setFDesc(e.target.value)} placeholder="Description (e.g. Dinner for 2)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input type="number" step="0.01" value={fAmt} onChange={(e) => setFAmt(e.target.value)} placeholder="Amount ($)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Post Charge</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Folio #</th><th className="p-3">Guest</th><th className="p-3">Item</th><th className="p-3">Amount</th><th className="p-3">Status</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(data.folios ?? []).map((f) => (
                  <tr key={f.id}>
                    <td className="p-3 font-mono text-xs">{f.folio_code}</td>
                    <td className="p-3 font-medium">{f.guest_name || `#${f.reservation_id}`}</td>
                    <td className="p-3 text-slate-600">{f.category} · {f.description}</td>
                    <td className="p-3 font-semibold">${Number(f.amount).toLocaleString()}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${f.status === 'settled' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{f.status}</span></td>
                    <td className="p-3">{f.status === 'open' && <button onClick={() => settleFolio(f.id)} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Settle</button>}</td>
                  </tr>
                ))}
                {(data.folios ?? []).length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No folio charges posted yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
