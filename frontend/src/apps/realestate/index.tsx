import { useEffect, useState } from 'react';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface PropertyUnit { id: number; unit_code: string; property_name: string; unit_type: string; area_sqft: number; monthly_rent: number | string; status: string; }
interface Lease { id: number; lease_number: string; unit_id: number; unit_code?: string; property_name?: string; tenant_name: string; start_date: string; term_months: number; monthly_rent: number | string; deposit_amount: number | string; status: string; }
interface Ticket { id: number; ticket_no: string; unit_id: number; unit_code?: string; property_name?: string; category: string; issue: string; priority: string; status: string; }
interface OverviewData { units: PropertyUnit[]; leases: Lease[]; tickets?: Ticket[]; kpis: { total_units: number; leased_units: number; vacant_units: number; occupancy_rate: number; monthly_rent_roll: number; total_deposits: number; open_tickets?: number }; }

export default function RealEstateApp({ tenantId, companyId }: ProductAppProps) {
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'leases' | 'units' | 'tickets'>('leases');
  const [data, setData] = useState<OverviewData>({ units: [], leases: [], tickets: [], kpis: { total_units: 0, leased_units: 0, vacant_units: 0, occupancy_rate: 0, monthly_rent_roll: 0, total_deposits: 0, open_tickets: 0 } });
  const [msg, setMsg] = useState<string | null>(null);

  const [uCode, setUCode] = useState('');
  const [uProp, setUProp] = useState('');
  const [uType, setUType] = useState('office');
  const [uSqft, setUSqft] = useState('1500');
  const [uRent, setURent] = useState('3200');

  const [lUnitId, setLUnitId] = useState('');
  const [lTenant, setLTenant] = useState('');
  const [lTerm, setLTerm] = useState('12');
  const [lDeposit, setLDeposit] = useState('6400');
  const [tUnitId, setTUnitId] = useState('');
  const [tCat, setTCat] = useState('hvac');
  const [tIssue, setTIssue] = useState('');
  const [tPrio, setTPrio] = useState('high');

  const load = async () => {
    const res = await apiRequest<{ data: OverviewData }>('/api/v1/realestate/overview', { context: ctx });
    setData(res.data);
    if (!lUnitId && res.data.units.length > 0) setLUnitId(String(res.data.units[0].id));
    if (!tUnitId && res.data.units.length > 0) setTUnitId(String(res.data.units[0].id));
  };

  useEffect(() => { load().catch(() => {}); }, [companyId]);

  const addUnit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!uCode.trim() || !uProp.trim()) return;
    await apiRequest('/api/v1/realestate/units', {
      method: 'POST',
      context: ctx,
      body: { unit_code: uCode, property_name: uProp, unit_type: uType, area_sqft: Number(uSqft), monthly_rent: Number(uRent) },
    });
    setUCode(''); setUProp('');
    setMsg('Property unit added to portfolio.');
    await load();
  };

  const addLease = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!lUnitId || !lTenant.trim()) return;
    await apiRequest('/api/v1/realestate/leases', {
      method: 'POST',
      context: ctx,
      body: { unit_id: Number(lUnitId), tenant_name: lTenant, term_months: Number(lTerm), deposit_amount: Number(lDeposit) },
    });
    setLTenant('');
    setMsg('Lease executed — unit automatically marked leased.');
    await load();
  };

  const setLeaseStatus = async (id: number, status: string) => {
    await apiRequest(`/api/v1/realestate/leases/${id}/status`, {
      method: 'POST',
      context: ctx,
      body: { status },
    });
    setMsg(status === 'terminated' ? 'Lease terminated — unit returned to vacant inventory.' : `Lease marked ${status}.`);
    await load();
  };

  const addTicket = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!tUnitId || !tIssue.trim()) return;
    await apiRequest('/api/v1/realestate/tickets', {
      method: 'POST', context: ctx,
      body: { unit_id: Number(tUnitId), category: tCat, issue: tIssue, priority: tPrio },
    });
    setTIssue('');
    setMsg('Tenant maintenance ticket logged.');
    await load();
  };

  const setTicketStatus = async (id: number, status: string) => {
    await apiRequest(`/api/v1/realestate/tickets/${id}/status`, { method: 'POST', context: ctx, body: { status } });
    setMsg(`Ticket marked ${status}.`);
    await load();
  };

  const exportCsv = () => {
    const rows = [
      ['Lease #', 'Unit', 'Property', 'Tenant', 'Monthly Rent', 'Deposit', 'Status'],
      ...data.leases.map((l) => [l.lease_number, l.unit_code || '', l.property_name || '', l.tenant_name, String(l.monthly_rent), String(l.deposit_amount), l.status]),
    ];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'boltoni-realestate-rentroll.csv';
    a.click();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Real Estate & Leasing</h2>
          <p className="text-sm text-slate-500">Commercial & residential property portfolio, lease agreements, vacancy sync, and monthly rent roll.</p>
        </div>
        <button onClick={exportCsv} className="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
          Export Rent Roll CSV
        </button>
      </div>

      {msg && <div className="px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{msg}</div>}

      <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Portfolio Occupancy</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.occupancy_rate}% ({data.kpis.leased_units}/{data.kpis.total_units})</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Vacant Units</div>
          <div className="text-2xl font-bold text-amber-600 mt-1">{data.kpis.vacant_units}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Monthly Rent Roll</div>
          <div className="text-2xl font-bold text-emerald-600 mt-1">${data.kpis.monthly_rent_roll.toLocaleString()}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Security Deposits</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">${data.kpis.total_deposits.toLocaleString()}</div>
        </div>
      </div>

      <div className="flex gap-2 border-b border-slate-200 pb-2">
        <button onClick={() => setTab('leases')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'leases' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Active Leases & Rent Roll
        </button>
        <button onClick={() => setTab('units')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'units' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Property Units
        </button>
        <button onClick={() => setTab('tickets')} className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold ${tab === 'tickets' ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}>
          Maintenance Tickets
        </button>
      </div>

      {tab === 'leases' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addLease} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Execute New Lease</h3>
            <select value={lUnitId} onChange={(e) => setLUnitId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select unit...</option>
              {data.units.map((u) => <option key={u.id} value={u.id}>{u.unit_code} — {u.property_name} (${Number(u.monthly_rent)}/mo)</option>)}
            </select>
            <input value={lTenant} onChange={(e) => setLTenant(e.target.value)} placeholder="Tenant / Lessee name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <div className="grid grid-cols-2 gap-2">
              <input type="number" min={1} value={lTerm} onChange={(e) => setLTerm(e.target.value)} placeholder="Term (mo)" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
              <input type="number" step="0.01" value={lDeposit} onChange={(e) => setLDeposit(e.target.value)} placeholder="Deposit ($)" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            </div>
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Sign Lease</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Lease #</th><th className="p-3">Unit</th><th className="p-3">Tenant</th><th className="p-3">Rent / mo</th><th className="p-3">Status</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.leases.map((l) => (
                  <tr key={l.id}>
                    <td className="p-3 font-mono text-xs">{l.lease_number}</td>
                    <td className="p-3">{l.unit_code || `#${l.unit_id}`} · {l.property_name}</td>
                    <td className="p-3 font-medium">{l.tenant_name}</td>
                    <td className="p-3 font-semibold">${Number(l.monthly_rent).toLocaleString()}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${l.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>{l.status}</span></td>
                    <td className="p-3">
                      {l.status === 'active' && <button onClick={() => setLeaseStatus(l.id, 'terminated')} className="px-2 py-1 text-xs rounded bg-rose-600 text-white">Terminate</button>}
                    </td>
                  </tr>
                ))}
                {data.leases.length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No leases signed yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'units' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addUnit} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Add Property Unit</h3>
            <input value={uCode} onChange={(e) => setUCode(e.target.value)} placeholder="Unit code (e.g. TWR-A-402)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={uProp} onChange={(e) => setUProp(e.target.value)} placeholder="Property / Building name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <div className="grid grid-cols-2 gap-2">
              <select value={uType} onChange={(e) => setUType(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <option value="apartment">Apartment</option>
                <option value="office">Office</option>
                <option value="retail">Retail</option>
                <option value="villa">Villa</option>
                <option value="warehouse">Warehouse</option>
              </select>
              <input type="number" value={uSqft} onChange={(e) => setUSqft(e.target.value)} placeholder="Sq.Ft" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            </div>
            <input type="number" step="0.01" value={uRent} onChange={(e) => setURent(e.target.value)} placeholder="Monthly rent ($)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Add Unit</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Code</th><th className="p-3">Property</th><th className="p-3">Type</th><th className="p-3">Area</th><th className="p-3">Rent</th><th className="p-3">Status</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.units.map((u) => (
                  <tr key={u.id}>
                    <td className="p-3 font-mono text-xs font-semibold">{u.unit_code}</td>
                    <td className="p-3 font-medium">{u.property_name}</td>
                    <td className="p-3 capitalize text-slate-600">{u.unit_type}</td>
                    <td className="p-3">{u.area_sqft} sqft</td>
                    <td className="p-3 font-semibold">${Number(u.monthly_rent).toLocaleString()}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${u.status === 'leased' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{u.status}</span></td>
                  </tr>
                ))}
                {data.units.length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No property units yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'tickets' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addTicket} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Log Tenant Maintenance Ticket</h3>
            <select value={tUnitId} onChange={(e) => setTUnitId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select unit...</option>
              {data.units.map((u) => <option key={u.id} value={u.id}>{u.unit_code} — {u.property_name}</option>)}
            </select>
            <div className="grid grid-cols-2 gap-2">
              <select value={tCat} onChange={(e) => setTCat(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <option value="hvac">HVAC</option><option value="plumbing">Plumbing</option><option value="electrical">Electrical</option><option value="general">General</option>
              </select>
              <select value={tPrio} onChange={(e) => setTPrio(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option>
              </select>
            </div>
            <input value={tIssue} onChange={(e) => setTIssue(e.target.value)} placeholder="Describe maintenance issue..." className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Create Ticket</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Ticket #</th><th className="p-3">Unit</th><th className="p-3">Issue</th><th className="p-3">Status</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(data.tickets ?? []).map((t) => (
                  <tr key={t.id}>
                    <td className="p-3 font-mono text-xs">{t.ticket_no}</td>
                    <td className="p-3 font-medium">{t.unit_code || `#${t.unit_id}`}</td>
                    <td className="p-3 text-slate-600">{t.category.toUpperCase()} · {t.issue}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${t.status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{t.status}</span></td>
                    <td className="p-3 space-x-1">
                      {t.status === 'open' && <button onClick={() => setTicketStatus(t.id, 'in_progress')} className="px-2 py-1 text-xs rounded bg-blue-600 text-white">Dispatch</button>}
                      {t.status !== 'resolved' && <button onClick={() => setTicketStatus(t.id, 'resolved')} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Resolve</button>}
                    </td>
                  </tr>
                ))}
                {(data.tickets ?? []).length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No maintenance tickets logged.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
