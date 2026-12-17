import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Bundle {
  slug: string;
  name: string;
  required_apps: string[];
  extensions: string[];
  regulated: boolean;
  activated: boolean;
}

interface CountryPack {
  country_code: string;
  name: string;
  tax_regime: string;
  default_tax_rate: number;
  currency: string;
  fiscal_start_month: number;
}

interface ModuleFamily {
  family: string;
  module_range: string;
  count: number;
  owning_app: string;
  highlights: string;
}

interface PosSale {
  id: number;
  receipt_number: string;
  customer_name: string;
  payment_method: string;
  subtotal: string;
  tax_amount: string;
  total_amount: string;
  currency: string;
}

interface VerticalRecord {
  id: number;
  bundle_slug: string;
  record_type: string;
  reference_code: string;
  title: string;
  party_name: string | null;
  amount: string;
  currency: string;
  status: string;
}

interface VerticalWorkspaceConfig {
  recordType: string;
  entityLabel: string;
  titleLabel: string;
  titlePlaceholder: string;
  partyLabel: string;
  partyPlaceholder: string;
  amountLabel: string;
  stages: string[];
}

const VERTICAL_CONFIGS: Record<string, VerticalWorkspaceConfig> = {
  'healthcare-hospital': {
    recordType: 'patient_visit',
    entityLabel: 'Patient OPD / IPD Visit',
    titleLabel: 'Diagnosis / Department',
    titlePlaceholder: 'e.g. Cardiology OPD Consultation',
    partyLabel: 'Patient Name',
    partyPlaceholder: 'e.g. Arjun Menon',
    amountLabel: 'Visit / Ward Fee',
    stages: ['admitted', 'in_treatment', 'discharged'],
  },
  'education-campus': {
    recordType: 'student_admission',
    entityLabel: 'Student Admission & Fee',
    titleLabel: 'Program / Course',
    titlePlaceholder: 'e.g. B.Tech Computer Science — Fall 2026',
    partyLabel: 'Student Name',
    partyPlaceholder: 'e.g. Meera Krishnan',
    amountLabel: 'Tuition Fee',
    stages: ['applied', 'enrolled', 'fee_paid'],
  },
  'construction-infrastructure': {
    recordType: 'boq_package',
    entityLabel: 'BOQ / Site Work Package',
    titleLabel: 'BOQ Item / Site Milestone',
    titlePlaceholder: 'e.g. Foundation Concrete Pour — Tower A',
    partyLabel: 'Client / Subcontractor',
    partyPlaceholder: 'e.g. Metro Infra Builders',
    amountLabel: 'Contract / Progress Value',
    stages: ['estimated', 'in_progress', 'billed'],
  },
  'hospitality-hotels': {
    recordType: 'room_reservation',
    entityLabel: 'Room Reservation & Folio',
    titleLabel: 'Room Type & Stay',
    titlePlaceholder: 'e.g. Deluxe Suite 402 (3 Nights)',
    partyLabel: 'Guest Name',
    partyPlaceholder: 'e.g. Sarah Jenkins',
    amountLabel: 'Folio Total',
    stages: ['reserved', 'checked_in', 'checked_out'],
  },
  'logistics-transportation': {
    recordType: 'consignment',
    entityLabel: 'Freight Consignment & POD',
    titleLabel: 'Route & Cargo',
    titlePlaceholder: 'e.g. Kochi Port → Bangalore Hub (12 Pallets)',
    partyLabel: 'Shipper / Consignee',
    partyPlaceholder: 'e.g. Southern Trade Exports',
    amountLabel: 'Freight Charge',
    stages: ['booked', 'in_transit', 'delivered_pod'],
  },
  'real-estate-property': {
    recordType: 'property_lease',
    entityLabel: 'Unit Booking / Lease Agreement',
    titleLabel: 'Property / Unit',
    titlePlaceholder: 'e.g. Skyline Plaza — Unit 12B',
    partyLabel: 'Tenant / Buyer',
    partyPlaceholder: 'e.g. Horizon Tech LLP',
    amountLabel: 'Rent / Booking Value',
    stages: ['booked', 'agreement_signed', 'active_lease'],
  },
  'food-restaurant': {
    recordType: 'kitchen_kot',
    entityLabel: 'Kitchen Order Ticket (KOT)',
    titleLabel: 'Table & Menu Order',
    titlePlaceholder: 'e.g. Table 7 — 2x Grill Platter, 2x Beverages',
    partyLabel: 'Guest / Table',
    partyPlaceholder: 'e.g. Table 7',
    amountLabel: 'Order Total',
    stages: ['ordered', 'preparing', 'served'],
  },
  'retail-supermarket': {
    recordType: 'store_promo',
    entityLabel: 'Store Campaign / Loyalty Batch',
    titleLabel: 'Promotion / Shelf Plan',
    titlePlaceholder: 'e.g. Weekend Fresh Produce 15% Off',
    partyLabel: 'Store Branch',
    partyPlaceholder: 'e.g. Flagship Store #01',
    amountLabel: 'Budget / Target Revenue',
    stages: ['scheduled', 'live', 'completed'],
  },
  'manufacturing-industrial': {
    recordType: 'shop_floor_batch',
    entityLabel: 'Production Batch / Traceability Lot',
    titleLabel: 'Lot / Routing Description',
    titlePlaceholder: 'e.g. Batch #2026-Q4 Precision Valves',
    partyLabel: 'Plant / Line',
    partyPlaceholder: 'e.g. Assembly Line 2',
    amountLabel: 'Batch Cost',
    stages: ['planned', 'running', 'qc_released'],
  },
  'it-saas-consultancy': {
    recordType: 'saas_subscription',
    entityLabel: 'Client Retainer / Usage Subscription',
    titleLabel: 'Plan / SOW Deliverable',
    titlePlaceholder: 'e.g. Enterprise Cloud Retainer (Annual)',
    partyLabel: 'Client Organization',
    partyPlaceholder: 'e.g. Apex FinTech Inc.',
    amountLabel: 'Recurring Value',
    stages: ['trial', 'active', 'renewed'],
  },
};

export default function VerticalsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'bundles' | 'workspace' | 'pos' | 'catalogue'>('bundles');
  const [activeBundleSlug, setActiveBundleSlug] = useState<string>('healthcare-hospital');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  // Vertical record form
  const [recTitle, setRecTitle] = useState('');
  const [recParty, setRecParty] = useState('');
  const [recAmount, setRecAmount] = useState('');

  // POS form
  const [customer, setCustomer] = useState('Walk-in Customer');
  const [subtotal, setSubtotal] = useState('');
  const [paymentMethod, setPaymentMethod] = useState('card');

  const ctx = { tenantId, companyId };

  const bundlesQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'verticals', 'bundles'],
    queryFn: () =>
      apiRequest<{
        bundles: Bundle[];
        country_packs: CountryPack[];
        active_country_pack: CountryPack | null;
        master_catalogue: ModuleFamily[];
      }>('/api/v1/verticals/bundles', { context: ctx }),
  });

  const recordsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'verticals', 'records', activeBundleSlug],
    queryFn: () => apiRequest<{ data: VerticalRecord[] }>(`/api/v1/verticals/bundles/${activeBundleSlug}/records`, { context: ctx }),
    enabled: tab === 'workspace',
  });

  const posQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'verticals', 'pos'],
    queryFn: () => apiRequest<{ data: PosSale[] }>('/api/v1/verticals/pos/sales', { context: ctx }),
  });

  const activateBundle = useMutation({
    mutationFn: (slug: string) =>
      apiRequest<{ installed_apps: string[] }>(`/api/v1/verticals/bundles/${slug}/activate`, {
        method: 'POST',
        context: ctx,
      }),
    onSuccess: (res, slug) => {
      setError(null);
      setSuccess(`Industry bundle '${slug}' activated! Provisioned apps: ${res.installed_apps.join(', ')}.`);
      qc.invalidateQueries({ queryKey: ['tenant', tenantId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createRecord = useMutation({
    mutationFn: () => {
      const cfg = VERTICAL_CONFIGS[activeBundleSlug] ?? VERTICAL_CONFIGS['healthcare-hospital'];
      return apiRequest(`/api/v1/verticals/bundles/${activeBundleSlug}/records`, {
        method: 'POST',
        context: ctx,
        body: {
          record_type: cfg.recordType,
          title: recTitle,
          party_name: recParty || null,
          amount: Number(recAmount || 0),
          status: cfg.stages[0],
        },
      });
    },
    onSuccess: () => {
      setError(null);
      setSuccess('Vertical operational record created.');
      setRecTitle('');
      setRecParty('');
      setRecAmount('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'verticals', 'records', activeBundleSlug] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const advanceStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) =>
      apiRequest(`/api/v1/verticals/bundles/${activeBundleSlug}/records/${id}/status`, {
        method: 'POST',
        context: ctx,
        body: { status },
      }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'verticals', 'records', activeBundleSlug] });
    },
  });

  const setCountryPack = useMutation({
    mutationFn: (countryCode: string) =>
      apiRequest('/api/v1/verticals/country-pack', {
        method: 'POST',
        context: ctx,
        body: { country_code: countryCode },
      }),
    onSuccess: (_d, code) => {
      setError(null);
      setSuccess(`Country localization pack '${code}' activated.`);
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'verticals'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createPosSale = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/verticals/pos/sales', {
        method: 'POST',
        context: ctx,
        body: { customer_name: customer, payment_method: paymentMethod, subtotal: Number(subtotal) },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('POS receipt completed & pos.sale.completed.v1 recorded in Outbox.');
      setSubtotal('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const bundles = bundlesQuery.data?.bundles ?? [];
  const packs = bundlesQuery.data?.country_packs ?? [];
  const activePack = bundlesQuery.data?.active_country_pack;
  const catalogue = bundlesQuery.data?.master_catalogue ?? [];
  const sales = posQuery.data?.data ?? [];
  const records = recordsQuery.data?.data ?? [];

  const activeBundle = bundles.find((b) => b.slug === activeBundleSlug);
  const activeCfg = VERTICAL_CONFIGS[activeBundleSlug] ?? VERTICAL_CONFIGS['healthcare-hospital'];

  function openVerticalWorkspace(slug: string) {
    setActiveBundleSlug(slug);
    setTab('workspace');
    setError(null);
    setSuccess(null);
  }

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Wave 5 — Industry Verticals, Live Workspaces & Retail POS</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Activate any industry bundle and click <strong>Open Workspace</strong> to run its live domain operations.
          </p>
        </div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'bundles' ? 'active' : ''}`} onClick={() => setTab('bundles')}>Industry Bundles & Country Packs</button>
        <button className={`tab-btn ${tab === 'workspace' ? 'active' : ''}`} onClick={() => setTab('workspace')}>
          Active Vertical Workspace ({activeBundle?.name ?? activeBundleSlug})
        </button>
        <button className={`tab-btn ${tab === 'pos' ? 'active' : ''}`} onClick={() => setTab('pos')}>Retail POS Checkout ({sales.length})</button>
        <button className={`tab-btn ${tab === 'catalogue' ? 'active' : ''}`} onClick={() => setTab('catalogue')}>Product Families</button>
      </div>

      {tab === 'bundles' && (
        <>
          <div className="card">
            <div className="card-header">
              <h3 className="card-title">Country Localization Pack (Tax & Fiscal)</h3>
              {activePack && (
                <span className="badge badge-active">
                  Active: {activePack.country_code} • {activePack.tax_regime} {activePack.default_tax_rate}% ({activePack.currency})
                </span>
              )}
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
              {packs.map((p) => (
                <button
                  key={p.country_code}
                  className={`btn ${activePack?.country_code === p.country_code ? 'btn-teal' : 'btn-outline'}`}
                  onClick={() => setCountryPack.mutate(p.country_code)}
                >
                  {p.name} ({p.default_tax_rate}%)
                </button>
              ))}
            </div>
          </div>

          <div className="grid-3">
            {bundles.map((b) => (
              <div className="card" key={b.slug} style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <strong>{b.name}</strong>
                  <span className={`badge ${b.activated ? 'badge-active' : b.regulated ? 'badge-warn' : 'badge-muted'}`}>
                    {b.activated ? 'Activated' : b.regulated ? 'Regulated' : 'Available'}
                  </span>
                </div>
                <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>
                  Shared Apps: <code>{b.required_apps.join(', ')}</code>
                </div>
                <div style={{ fontSize: 12, color: 'var(--slate-700)', flex: 1 }}>
                  Extensions: {b.extensions.join(' • ')}
                </div>
                <div style={{ display: 'flex', gap: 8, marginTop: 6 }}>
                  {b.activated ? (
                    <>
                      <button className="btn btn-teal" style={{ flex: 1 }} onClick={() => openVerticalWorkspace(b.slug)}>
                        Open Workspace →
                      </button>
                      {b.slug === 'retail-supermarket' && (
                        <button className="btn btn-outline" onClick={() => setTab('pos')}>POS</button>
                      )}
                    </>
                  ) : (
                    <button
                      className="btn btn-primary"
                      style={{ flex: 1 }}
                      onClick={() => activateBundle.mutate(b.slug)}
                      disabled={activateBundle.isPending}
                    >
                      Activate Industry Bundle
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        </>
      )}

      {tab === 'workspace' && (
        <>
          <div className="card" style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12, flexWrap: 'wrap' }}>
            <div>
              <h3 className="card-title">{activeBundle?.name ?? activeBundleSlug} — {activeCfg.entityLabel}</h3>
              <div style={{ fontSize: 12, color: 'var(--slate-500)', marginTop: 4 }}>
                Workflow stages: {activeCfg.stages.join(' → ')}
              </div>
            </div>
            <select
              className="select"
              style={{ width: 'auto', minWidth: 260 }}
              value={activeBundleSlug}
              onChange={(e) => setActiveBundleSlug(e.target.value)}
            >
              {bundles.map((b) => (
                <option key={b.slug} value={b.slug}>{b.name} {b.activated ? '(Active)' : ''}</option>
              ))}
            </select>
          </div>

          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>New {activeCfg.entityLabel}</h3>
            <form onSubmit={(e) => { e.preventDefault(); createRecord.mutate(); }} className="grid-3">
              <div>
                <label className="label">{activeCfg.partyLabel}</label>
                <input className="input" placeholder={activeCfg.partyPlaceholder} value={recParty} onChange={(e) => setRecParty(e.target.value)} required />
              </div>
              <div>
                <label className="label">{activeCfg.titleLabel}</label>
                <input className="input" placeholder={activeCfg.titlePlaceholder} value={recTitle} onChange={(e) => setRecTitle(e.target.value)} required />
              </div>
              <div>
                <label className="label">{activeCfg.amountLabel}</label>
                <input className="input" type="number" step="0.01" min="0" placeholder="250.00" value={recAmount} onChange={(e) => setRecAmount(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit" disabled={createRecord.isPending}>
                  Create {activeCfg.entityLabel}
                </button>
              </div>
            </form>
          </div>

          <div className="card">
            <table className="table">
              <thead>
                <tr>
                  <th>Ref #</th>
                  <th>{activeCfg.partyLabel}</th>
                  <th>{activeCfg.titleLabel}</th>
                  <th>{activeCfg.amountLabel}</th>
                  <th>Status</th>
                  <th>Advance Workflow</th>
                </tr>
              </thead>
              <tbody>
                {records.length === 0 ? (
                  <tr>
                    <td colSpan={6} style={{ textAlign: 'center', color: 'var(--slate-500)' }}>
                      No {activeCfg.entityLabel.toLowerCase()} records yet. Create one above!
                    </td>
                  </tr>
                ) : (
                  records.map((r) => {
                    const idx = activeCfg.stages.indexOf(r.status);
                    const nextStage = idx >= 0 && idx < activeCfg.stages.length - 1 ? activeCfg.stages[idx + 1] : null;
                    return (
                      <tr key={r.id}>
                        <td><strong>{r.reference_code}</strong></td>
                        <td>{r.party_name ?? '—'}</td>
                        <td>{r.title}</td>
                        <td><strong>{r.currency} {Number(r.amount).toFixed(2)}</strong></td>
                        <td>
                          <span className={`badge ${nextStage === null ? 'badge-active' : 'badge-warn'}`}>
                            {r.status.replace(/_/g, ' ')}
                          </span>
                        </td>
                        <td>
                          {nextStage ? (
                            <button
                              className="btn btn-primary"
                              style={{ padding: '4px 10px', fontSize: 12 }}
                              onClick={() => advanceStatus.mutate({ id: r.id, status: nextStage })}
                            >
                              Move to {nextStage.replace(/_/g, ' ')} →
                            </button>
                          ) : (
                            <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>Completed</span>
                          )}
                        </td>
                      </tr>
                    );
                  })
                )}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'pos' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>POS Checkout Register</h3>
            <form onSubmit={(e) => { e.preventDefault(); createPosSale.mutate(); }} className="grid-3">
              <div><label className="label">Customer</label><input className="input" value={customer} onChange={(e) => setCustomer(e.target.value)} required /></div>
              <div><label className="label">Subtotal</label><input className="input" type="number" step="0.01" min="0.01" value={subtotal} onChange={(e) => setSubtotal(e.target.value)} required /></div>
              <div>
                <label className="label">Payment Method</label>
                <select className="select" value={paymentMethod} onChange={(e) => setPaymentMethod(e.target.value)}>
                  <option value="card">Card</option>
                  <option value="cash">Cash</option>
                  <option value="upi">UPI / Instant</option>
                </select>
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Complete POS Sale</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Receipt #</th><th>Customer</th><th>Method</th><th>Subtotal</th><th>Tax</th><th>Total</th></tr></thead>
              <tbody>
                {sales.map((s) => (
                  <tr key={s.id}>
                    <td><strong>{s.receipt_number}</strong></td>
                    <td>{s.customer_name}</td>
                    <td style={{ textTransform: 'uppercase' }}>{s.payment_method}</td>
                    <td>{Number(s.subtotal).toFixed(2)}</td>
                    <td>{Number(s.tax_amount).toFixed(2)}</td>
                    <td><strong>{s.currency} {Number(s.total_amount).toFixed(2)}</strong></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'catalogue' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 14 }}>Product Families Summary</h3>
          <table className="table">
            <thead><tr><th>Product Family</th><th>Modules</th><th>Count</th><th>Owning Package</th><th>Functional Scope</th></tr></thead>
            <tbody>
              {catalogue.map((f) => (
                <tr key={f.family}>
                  <td><strong>{f.family}</strong></td>
                  <td><code>{f.module_range}</code></td>
                  <td>{f.count}</td>
                  <td><span className="badge badge-active">{f.owning_app}</span></td>
                  <td>{f.highlights}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
