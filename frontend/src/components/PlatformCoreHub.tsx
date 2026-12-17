import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, Calendar, GitBranch, Mail, MessageSquare, Percent, Pin, Ruler, Send, Share2, Zap } from 'lucide-react';
import { apiRequest } from '../lib/api';

interface CoreHubProps {
  tenantId: number;
  companyId: number;
  coreModules?: Array<{ num: string; name: string; family: string; scope: string; app_slug: string }>;
  onOpenModule?: (num: string) => void;
}

const DEFAULT_EVENTS = [
  'Lead Captured',
  'Approval Requests',
  'Budget Overruns',
  'SLA Escalations',
  'Invoice & Payment',
  'System Security',
];

export function PlatformCoreHub({ tenantId, companyId, coreModules = [], onOpenModule }: CoreHubProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'guide' | 'leads' | 'mail' | 'chat' | 'notifs' | 'tax' | 'approvals' | 'uoms' | 'holidays'>('guide');
  const [selectedCoreNum, setSelectedCoreNum] = useState<string>('');
  const [coreSearch, setCoreSearch] = useState('');
  const [notice, setNotice] = useState<string | null>(null);

  // Lead connector & capture form
  const [provider, setProvider] = useState<'meta' | 'justdial' | 'indiamart' | 'google_ads' | 'tradeindia' | 'linkedin' | 'whatsapp' | 'custom'>('meta');
  const [connName, setConnName] = useState('Meta Lead Ads (FB & IG)');
  const [apiKey, setApiKey] = useState('');
  const [leadName, setLeadName] = useState('');
  const [leadPhone, setLeadPhone] = useState('');
  const [leadEmail, setLeadEmail] = useState('');
  const [leadInquiry, setLeadInquiry] = useState('');

  // Mail config & compose form
  const [driver, setDriver] = useState<'smtp' | 'ses' | 'sendgrid' | 'postmark' | 'm365' | 'google'>('smtp');
  const [host, setHost] = useState('smtp.boltoni.com');
  const [port, setPort] = useState('587');
  const [fromName, setFromName] = useState('Boltoni ERP');
  const [fromEmail, setFromEmail] = useState('noreply@boltoni.com');
  const [mailTo, setMailTo] = useState('');
  const [mailSubj, setMailSubj] = useState('');
  const [mailBody, setMailBody] = useState('');

  // Internal chat form
  const [channel, setChannel] = useState('#general');
  const [dmTo, setDmTo] = useState('');
  const [chatBody, setChatBody] = useState('');
  const [chatPrio, setChatPrio] = useState<'normal' | 'urgent'>('normal');

  // Tax, Approval Matrix, UOM & Holiday forms
  const [taxCode, setTaxCode] = useState('GST-18');
  const [taxName, setTaxName] = useState('Standard GST 18%');
  const [taxRate, setTaxRate] = useState('18');
  const [taxType, setTaxType] = useState<'exclusive' | 'inclusive'>('exclusive');

  const [apScope, setApScope] = useState('ALL');
  const [apName, setApName] = useState('');
  const [apMin, setApMin] = useState('5000');
  const [apRole, setApRole] = useState('CFO / Finance Director');
  const [apDelegate, setApDelegate] = useState('');

  const [uomCode, setUomCode] = useState('BOX');
  const [uomName, setUomName] = useState('Carton Box');
  const [uomCat, setUomCat] = useState<'unit' | 'weight' | 'length' | 'area' | 'volume' | 'time'>('unit');
  const [uomFactor, setUomFactor] = useState('12');

  const [holDate, setHolDate] = useState('2026-01-01');
  const [holName, setHolName] = useState('');
  const [holRegion, setHolRegion] = useState('HQ');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'core-hub'],
    queryFn: () =>
      apiRequest<{
        connectors: Array<{ id: number; provider: string; display_name: string; webhook_secret: string; is_active: boolean; leads_captured: number; last_sync_at: string | null }>;
        captured_leads: Array<{ id: number; lead_code: string; provider: string; full_name: string; phone: string | null; email: string | null; inquiry: string; status: string }>;
        mail_config: { driver: string; host: string; port: number; from_name: string; from_email: string; is_active: boolean } | null;
        mail_logs: Array<{ id: number; recipient: string; subject: string; driver: string; status: string; created_at: string }>;
        messages: Array<{ id: number; channel: string; sender_name: string; recipient_name: string | null; body: string; priority: string; is_pinned: boolean; created_at: string }>;
        notification_prefs: Array<{ id: number; event_category: string; in_app_enabled: boolean; email_enabled: boolean; whatsapp_enabled: boolean; webhook_enabled: boolean; digest_mode: string }>;
        tax_rules?: Array<{ id: number; tax_code: string; tax_name: string; rate_pct: string; tax_type: string; region: string; is_active: boolean }>;
        approval_rules?: Array<{ id: number; module_scope: string; rule_name: string; min_amount: string; approver_role: string; backup_delegate: string | null; sla_hours: number; is_active: boolean }>;
        uoms?: Array<{ id: number; uom_code: string; uom_name: string; category: string; conversion_factor: string }>;
        holidays?: Array<{ id: number; holiday_date: string; name: string; region: string; is_recurring: boolean }>;
      }>('/api/v1/workspace/core-hub', { context: ctx }),
  });

  const inv = (msg?: string) => {
    if (msg) setNotice(msg);
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'core-hub'] });
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'notifications'] });
  };

  const saveConn = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/connectors', { method: 'POST', context: ctx, body: { provider, display_name: connName, api_key_or_token: apiKey || null } }),
    onSuccess: () => { setApiKey(''); inv(`${connName} connector saved & active.`); },
  });

  const toggleConn = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/core-hub/connectors/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: () => inv('Connector status updated.'),
  });

  const captureLead = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/leads', {
      method: 'POST', context: ctx,
      body: { provider, full_name: leadName, phone: leadPhone || null, email: leadEmail || null, inquiry: leadInquiry },
    }),
    onSuccess: () => { setLeadName(''); setLeadPhone(''); setLeadEmail(''); setLeadInquiry(''); inv('Lead captured & alert sent to Notification Bell.'); },
  });

  const setLeadStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) =>
      apiRequest(`/api/v1/workspace/core-hub/leads/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: () => inv('Lead status updated.'),
  });

  const saveMail = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/mail-config', {
      method: 'POST', context: ctx,
      body: { driver, host, port: Number(port), from_name: fromName, from_email: fromEmail },
    }),
    onSuccess: () => inv('Enterprise mail server configuration saved.'),
  });

  const sendMail = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/mail/send', {
      method: 'POST', context: ctx,
      body: { recipient: mailTo, subject: mailSubj, body: mailBody },
    }),
    onSuccess: () => { setMailTo(''); setMailSubj(''); setMailBody(''); inv('Email dispatched and logged.'); },
  });

  const sendMsg = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/messages', {
      method: 'POST', context: ctx,
      body: { channel, recipient_name: dmTo || null, body: chatBody, priority: chatPrio },
    }),
    onSuccess: () => { setChatBody(''); setDmTo(''); inv(); },
  });

  const pinMsg = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/core-hub/messages/${id}/pin`, { method: 'POST', context: ctx }),
    onSuccess: () => inv(),
  });

  const savePref = useMutation({
    mutationFn: (p: { event_category: string; in_app_enabled: boolean; email_enabled: boolean; whatsapp_enabled: boolean; webhook_enabled: boolean; digest_mode: string }) =>
      apiRequest('/api/v1/workspace/core-hub/notification-prefs', { method: 'POST', context: ctx, body: p }),
    onSuccess: () => inv('Notification channel preferences saved.'),
  });

  const saveTax = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/tax-rules', {
      method: 'POST', context: ctx,
      body: { tax_code: taxCode, tax_name: taxName, rate_pct: Number(taxRate), tax_type: taxType },
    }),
    onSuccess: () => { setTaxCode(''); setTaxName(''); inv('Tax rule saved across ERP modules.'); },
  });

  const toggleTax = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/core-hub/tax-rules/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: () => inv(),
  });

  const saveApproval = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/approval-rules', {
      method: 'POST', context: ctx,
      body: { module_scope: apScope, rule_name: apName, min_amount: Number(apMin), approver_role: apRole, backup_delegate: apDelegate || null },
    }),
    onSuccess: () => { setApName(''); setApDelegate(''); inv('Approval delegation rule created.'); },
  });

  const toggleApproval = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/core-hub/approval-rules/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: () => inv(),
  });

  const saveUom = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/uoms', {
      method: 'POST', context: ctx,
      body: { uom_code: uomCode, uom_name: uomName, category: uomCat, conversion_factor: Number(uomFactor) },
    }),
    onSuccess: () => { setUomCode(''); setUomName(''); inv('Shared UOM saved.'); },
  });

  const saveHoliday = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/core-hub/holidays', {
      method: 'POST', context: ctx,
      body: { holiday_date: holDate, name: holName, region: holRegion },
    }),
    onSuccess: () => { setHolName(''); inv('Company holiday added.'); },
  });

  const delHoliday = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/core-hub/holidays/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: () => inv(),
  });

  const providerLabels: Record<string, string> = {
    meta: 'Meta Lead Ads (FB & IG)',
    justdial: 'Justdial Live Leads',
    indiamart: 'IndiaMART B2B Leads',
    google_ads: 'Google Ads Lead Forms',
    tradeindia: 'TradeIndia B2B RFQs',
    linkedin: 'LinkedIn Lead Gen',
    whatsapp: 'WhatsApp Business API',
    custom: 'Custom Lead Webhook',
  };

  const prefsMap = new Map((q.data?.notification_prefs ?? []).map((p) => [p.event_category, p]));

  return (
    <div className="card" style={{ marginTop: 18 }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 14 }}>
        <div>
          <h3 className="card-title" style={{ margin: 0 }}>Platform Core — Lead Integrations, Mailing, Internal Messaging & Notification Controls</h3>
          <p style={{ margin: '3px 0 0', fontSize: 12.5, color: 'var(--slate-500)' }}>
            Shared enterprise backbone powering all installed Boltoni ERP applications.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
          <button className={`btn ${tab === 'guide' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('guide')}>
            Core Sub-Modules Guide ({coreModules.length})
          </button>
          <button className={`btn ${tab === 'leads' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('leads')}>
            <Share2 size={13} /> Lead Connectors ({(q.data?.captured_leads ?? []).length})
          </button>
          <button className={`btn ${tab === 'mail' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('mail')}>
            <Mail size={13} /> Mailing & SMTP ({(q.data?.mail_logs ?? []).length})
          </button>
          <button className={`btn ${tab === 'chat' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('chat')}>
            <MessageSquare size={13} /> Internal Chat ({(q.data?.messages ?? []).length})
          </button>
          <button className={`btn ${tab === 'notifs' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('notifs')}>
            <Bell size={13} /> Notification Controls
          </button>
          <button className={`btn ${tab === 'tax' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('tax')}>
            <Percent size={13} /> Tax Engine ({(q.data?.tax_rules ?? []).length})
          </button>
          <button className={`btn ${tab === 'approvals' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('approvals')}>
            <GitBranch size={13} /> Approval Matrix ({(q.data?.approval_rules ?? []).length})
          </button>
          <button className={`btn ${tab === 'uoms' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('uoms')}>
            <Ruler size={13} /> UOM Master ({(q.data?.uoms ?? []).length})
          </button>
          <button className={`btn ${tab === 'holidays' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '6px 12px', fontSize: 12 }} onClick={() => setTab('holidays')}>
            <Calendar size={13} /> Holidays ({(q.data?.holidays ?? []).length})
          </button>
        </div>
      </div>

      {notice && <div className="alert alert-success" style={{ marginBottom: 12 }}>{notice}</div>}

      {tab === 'guide' && (() => {
        const filteredCore = coreModules.filter((m) =>
          !coreSearch.trim() || `${m.num} ${m.name} ${m.scope} ${m.family}`.toLowerCase().includes(coreSearch.toLowerCase())
        );
        const activeMod = filteredCore.find((m) => m.num === selectedCoreNum) ?? filteredCore[0] ?? null;
        return (
          <div style={{ display: 'grid', gridTemplateColumns: 'minmax(260px, 1fr) minmax(300px, 1.35fr)', gap: 16 }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
              <input
                className="input"
                placeholder={`Filter ${coreModules.length} Platform Core sub-modules...`}
                value={coreSearch}
                onChange={(e) => setCoreSearch(e.target.value)}
              />
              <div style={{ maxHeight: 360, overflowY: 'auto', display: 'grid', gap: 6, paddingRight: 4 }}>
                {filteredCore.map((m) => {
                  const isSel = activeMod?.num === m.num;
                  return (
                    <button
                      key={m.num}
                      type="button"
                      onClick={() => setSelectedCoreNum(m.num)}
                      style={{
                        textAlign: 'left',
                        padding: '8px 11px',
                        borderRadius: 9,
                        border: isSel ? '1.5px solid var(--brand-red)' : '1px solid var(--slate-200)',
                        background: isSel ? 'rgba(224,0,0,0.06)' : '#ffffff',
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        gap: 8,
                      }}
                    >
                      <span style={{ fontSize: 12.5, fontWeight: isSel ? 700 : 600, color: 'var(--slate-900)' }}>
                        <code style={{ marginRight: 6 }}>#{m.num}</code> {m.name}
                      </span>
                      <span style={{ fontSize: 11, color: isSel ? 'var(--brand-red)' : 'var(--slate-400)' }}>→</span>
                    </button>
                  );
                })}
              </div>
            </div>

            <div style={{ padding: 16, borderRadius: 12, border: '1px solid var(--slate-200)', background: 'var(--slate-50)', display: 'flex', flexDirection: 'column', gap: 12 }}>
              {activeMod ? (
                <>
                  <div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap', marginBottom: 4 }}>
                      <span className="badge badge-brand">Platform Core • #{activeMod.num}</span>
                      <span className="badge badge-muted">{activeMod.family}</span>
                      <span className="badge badge-active">Always Active</span>
                    </div>
                    <h4 style={{ margin: '6px 0 0', fontSize: 17, color: 'var(--slate-900)' }}>{activeMod.name}</h4>
                  </div>

                  <div style={{ padding: 12, borderRadius: 10, background: '#ffffff', border: '1px solid var(--slate-200)' }}>
                    <div style={{ fontSize: 11, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: 'var(--brand-red)', marginBottom: 4 }}>
                      What This Sub-Module Is Used For
                    </div>
                    <p style={{ margin: 0, fontSize: 13.5, lineHeight: 1.55, color: 'var(--slate-800)' }}>
                      {activeMod.scope}.
                    </p>
                  </div>

                  <div style={{ padding: 12, borderRadius: 10, background: '#ffffff', border: '1px solid var(--slate-200)', fontSize: 12.5, color: 'var(--slate-700)', lineHeight: 1.5 }}>
                    <strong>How ERP Modules Use It:</strong> As a mandatory Platform Core capability, <strong>{activeMod.name}</strong> is immediately active on every workspace and shares standardized governance, audit trails, and configuration across Accounting, CRM, HRMS, Inventory, Manufacturing, Projects, and all industry packages.
                  </div>

                  {onOpenModule && (
                    <div style={{ marginTop: 'auto', display: 'flex', justifyContent: 'flex-end' }}>
                      <button className="btn btn-teal" onClick={() => onOpenModule(activeMod.num)}>
                        Open #{activeMod.num} Live Workspace →
                      </button>
                    </div>
                  )}
                </>
              ) : (
                <div style={{ fontSize: 13, color: 'var(--slate-500)' }}>Select any Platform Core sub-module on the left to inspect what it is used for.</div>
              )}
            </div>
          </div>
        );
      })()}

      {tab === 'leads' && (
        <div style={{ display: 'grid', gap: 16 }}>
          <div className="grid-2">
            <form onSubmit={(e) => { e.preventDefault(); saveConn.mutate(); }} style={{ display: 'grid', gap: 8, padding: 12, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
              <strong style={{ fontSize: 13.5 }}>Connect Lead Generation Source</strong>
              <select
                className="select"
                value={provider}
                onChange={(e) => {
                  const val = e.target.value as typeof provider;
                  setProvider(val);
                  setConnName(providerLabels[val] ?? val);
                }}
              >
                {Object.entries(providerLabels).map(([k, label]) => <option key={k} value={k}>{label}</option>)}
              </select>
              <input className="input" placeholder="Connector display name" value={connName} onChange={(e) => setConnName(e.target.value)} required />
              <input className="input" placeholder="API Key / Access Token (optional)" value={apiKey} onChange={(e) => setApiKey(e.target.value)} />
              <button className="btn btn-teal" type="submit">Save & Activate Connector</button>
            </form>

            <form onSubmit={(e) => { e.preventDefault(); captureLead.mutate(); }} style={{ display: 'grid', gap: 8, padding: 12, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
              <strong style={{ fontSize: 13.5 }}><Zap size={13} style={{ display: 'inline', verticalAlign: 'middle' }} /> Simulate / Capture Inbound Lead ({provider.toUpperCase()})</strong>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6 }}>
                <input className="input" placeholder="Buyer / Lead Name" value={leadName} onChange={(e) => setLeadName(e.target.value)} required />
                <input className="input" placeholder="Phone (+91...)" value={leadPhone} onChange={(e) => setLeadPhone(e.target.value)} />
              </div>
              <input className="input" type="email" placeholder="Email (optional)" value={leadEmail} onChange={(e) => setLeadEmail(e.target.value)} />
              <input className="input" placeholder="Inquiry / Product Requirement" value={leadInquiry} onChange={(e) => setLeadInquiry(e.target.value)} required />
              <button className="btn btn-primary" type="submit">Capture Lead</button>
            </form>
          </div>

          {(q.data?.connectors ?? []).length > 0 && (
            <table className="table">
              <thead><tr><th>Source</th><th>Display Name</th><th>Webhook Secret</th><th>Leads Captured</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {(q.data?.connectors ?? []).map((c) => (
                  <tr key={c.id}>
                    <td><span className="badge badge-brand">{c.provider.toUpperCase()}</span></td>
                    <td><strong>{c.display_name}</strong></td>
                    <td><code>{c.webhook_secret}</code></td>
                    <td><strong>{c.leads_captured}</strong></td>
                    <td><span className={`badge ${c.is_active ? 'badge-active' : 'badge-warn'}`}>{c.is_active ? 'active' : 'paused'}</span></td>
                    <td><button className="btn btn-outline" style={{ padding: '3px 9px', fontSize: 11 }} onClick={() => toggleConn.mutate(c.id)}>{c.is_active ? 'Pause' : 'Resume'}</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}

          <table className="table">
            <thead><tr><th>Lead #</th><th>Source</th><th>Buyer</th><th>Inquiry</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.captured_leads ?? []).map((l) => (
                <tr key={l.id}>
                  <td><code>{l.lead_code}</code></td>
                  <td><span className="badge badge-muted">{l.provider.toUpperCase()}</span></td>
                  <td><strong>{l.full_name}</strong>{l.phone ? <div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{l.phone}</div> : null}</td>
                  <td style={{ fontSize: 12.5 }}>{l.inquiry}</td>
                  <td><span className={`badge ${l.status === 'converted' ? 'badge-active' : 'badge-warn'}`}>{l.status}</span></td>
                  <td style={{ display: 'flex', gap: 4 }}>
                    {l.status === 'new' && <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => setLeadStatus.mutate({ id: l.id, status: 'qualified' })}>Qualify</button>}
                    {l.status !== 'converted' && <button className="btn btn-teal" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => setLeadStatus.mutate({ id: l.id, status: 'converted' })}>Convert</button>}
                  </td>
                </tr>
              ))}
              {(q.data?.captured_leads ?? []).length === 0 && <tr><td colSpan={6} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No external leads captured yet. Connect Meta, Justdial, or IndiaMART above.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'mail' && (
        <div style={{ display: 'grid', gap: 16 }}>
          <div className="grid-2">
            <form onSubmit={(e) => { e.preventDefault(); saveMail.mutate(); }} style={{ display: 'grid', gap: 8, padding: 12, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
              <strong style={{ fontSize: 13.5 }}>SMTP / Transactional Mail Server</strong>
              <select className="select" value={driver} onChange={(e) => setDriver(e.target.value as typeof driver)}>
                <option value="smtp">Custom SMTP</option><option value="ses">Amazon SES</option><option value="sendgrid">SendGrid</option>
                <option value="postmark">Postmark</option><option value="m365">Microsoft 365</option><option value="google">Google Workspace</option>
              </select>
              <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 6 }}>
                <input className="input" placeholder="SMTP Host" value={host} onChange={(e) => setHost(e.target.value)} required />
                <input className="input" type="number" placeholder="Port" value={port} onChange={(e) => setPort(e.target.value)} required />
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6 }}>
                <input className="input" placeholder="From Name" value={fromName} onChange={(e) => setFromName(e.target.value)} required />
                <input className="input" type="email" placeholder="From Email" value={fromEmail} onChange={(e) => setFromEmail(e.target.value)} required />
              </div>
              <button className="btn btn-teal" type="submit">Save Mail Server</button>
            </form>

            <form onSubmit={(e) => { e.preventDefault(); sendMail.mutate(); }} style={{ display: 'grid', gap: 8, padding: 12, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
              <strong style={{ fontSize: 13.5 }}><Send size={13} style={{ display: 'inline', verticalAlign: 'middle' }} /> Compose & Send ERP Email</strong>
              <input className="input" type="email" placeholder="Recipient email" value={mailTo} onChange={(e) => setMailTo(e.target.value)} required />
              <input className="input" placeholder="Subject" value={mailSubj} onChange={(e) => setMailSubj(e.target.value)} required />
              <textarea className="input" rows={2} placeholder="Email message body..." value={mailBody} onChange={(e) => setMailBody(e.target.value)} required />
              <button className="btn btn-primary" type="submit">Send Email</button>
            </form>
          </div>

          <table className="table">
            <thead><tr><th>Recipient</th><th>Subject</th><th>Driver</th><th>Status</th><th>Sent At</th></tr></thead>
            <tbody>
              {(q.data?.mail_logs ?? []).map((m) => (
                <tr key={m.id}>
                  <td><strong>{m.recipient}</strong></td>
                  <td>{m.subject}</td>
                  <td><code>{m.driver}</code></td>
                  <td><span className="badge badge-active">{m.status}</span></td>
                  <td style={{ fontSize: 12 }}>{new Date(m.created_at).toLocaleString()}</td>
                </tr>
              ))}
              {(q.data?.mail_logs ?? []).length === 0 && <tr><td colSpan={5} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No outbound emails dispatched yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'chat' && (
        <div style={{ display: 'grid', gap: 12 }}>
          <form onSubmit={(e) => { e.preventDefault(); sendMsg.mutate(); }} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <select className="select" style={{ width: 140 }} value={channel} onChange={(e) => setChannel(e.target.value)}>
              {['#general', '#sales-leads', '#finance', '#operations', '#support'].map((ch) => <option key={ch} value={ch}>{ch}</option>)}
            </select>
            <input className="input" style={{ width: 150 }} placeholder="@DM recipient (opt)" value={dmTo} onChange={(e) => setDmTo(e.target.value)} />
            <select className="select" style={{ width: 110 }} value={chatPrio} onChange={(e) => setChatPrio(e.target.value as 'normal' | 'urgent')}>
              <option value="normal">Normal</option><option value="urgent">Urgent</option>
            </select>
            <input className="input" style={{ flex: 1, minWidth: 200 }} placeholder="Type internal team message..." value={chatBody} onChange={(e) => setChatBody(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Send</button>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.messages ?? []).map((m) => (
              <div key={m.id} style={{ padding: '9px 12px', borderRadius: 10, border: m.is_pinned ? '1px solid var(--brand-red)' : '1px solid var(--slate-200)', display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 10 }}>
                <div>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)', display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap', marginBottom: 3 }}>
                    <span className="badge badge-muted">{m.channel}</span>
                    <strong>{m.sender_name}</strong>
                    {m.recipient_name && <span>→ <code>@{m.recipient_name}</code></span>}
                    {m.priority === 'urgent' && <span className="badge badge-danger">URGENT</span>}
                    {m.is_pinned && <span className="badge badge-brand">Pinned</span>}
                    <span>• {new Date(m.created_at).toLocaleString()}</span>
                  </div>
                  <div style={{ fontSize: 13 }}>{m.body}</div>
                </div>
                <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => pinMsg.mutate(m.id)} title="Pin / Unpin">
                  <Pin size={11} />
                </button>
              </div>
            ))}
            {(q.data?.messages ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No internal team messages posted yet.</div>}
          </div>
        </div>
      )}

      {tab === 'notifs' && (
        <table className="table">
          <thead><tr><th>ERP Event Category</th><th>In-App Bell</th><th>Email</th><th>WhatsApp / SMS</th><th>Webhook</th><th>Digest Mode</th></tr></thead>
          <tbody>
            {DEFAULT_EVENTS.map((cat) => {
              const p = prefsMap.get(cat) ?? {
                event_category: cat,
                in_app_enabled: true,
                email_enabled: true,
                whatsapp_enabled: false,
                webhook_enabled: false,
                digest_mode: 'instant',
              };
              const update = (patch: Partial<typeof p>) => savePref.mutate({ ...p, ...patch });
              return (
                <tr key={cat}>
                  <td><strong>{cat}</strong></td>
                  <td><input type="checkbox" checked={Boolean(p.in_app_enabled)} onChange={(e) => update({ in_app_enabled: e.target.checked })} /></td>
                  <td><input type="checkbox" checked={Boolean(p.email_enabled)} onChange={(e) => update({ email_enabled: e.target.checked })} /></td>
                  <td><input type="checkbox" checked={Boolean(p.whatsapp_enabled)} onChange={(e) => update({ whatsapp_enabled: e.target.checked })} /></td>
                  <td><input type="checkbox" checked={Boolean(p.webhook_enabled)} onChange={(e) => update({ webhook_enabled: e.target.checked })} /></td>
                  <td>
                    <select className="select" style={{ padding: '4px 8px', fontSize: 12 }} value={p.digest_mode} onChange={(e) => update({ digest_mode: e.target.value })}>
                      <option value="instant">Instant</option><option value="hourly">Hourly Digest</option><option value="daily">Daily Summary</option>
                    </select>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      )}

      {tab === 'tax' && (
        <div style={{ display: 'grid', gap: 12 }}>
          <form onSubmit={(e) => { e.preventDefault(); saveTax.mutate(); }} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <input className="input" style={{ width: 120 }} placeholder="Code (GST-18)" value={taxCode} onChange={(e) => setTaxCode(e.target.value.toUpperCase())} required />
            <input className="input" style={{ flex: 1, minWidth: 160 }} placeholder="Tax Name" value={taxName} onChange={(e) => setTaxName(e.target.value)} required />
            <input className="input" style={{ width: 90 }} type="number" step="0.01" placeholder="Rate %" value={taxRate} onChange={(e) => setTaxRate(e.target.value)} required />
            <select className="select" style={{ width: 120 }} value={taxType} onChange={(e) => setTaxType(e.target.value as 'exclusive' | 'inclusive')}>
              <option value="exclusive">Exclusive</option><option value="inclusive">Inclusive</option>
            </select>
            <button className="btn btn-teal" type="submit">Save Tax Rule</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Tax Name</th><th>Rate</th><th>Type</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.tax_rules ?? []).map((tx) => (
                <tr key={tx.id}>
                  <td><code>{tx.tax_code}</code></td>
                  <td><strong>{tx.tax_name}</strong></td>
                  <td><strong>{Number(tx.rate_pct)}%</strong></td>
                  <td><span className="badge badge-muted">{tx.tax_type}</span></td>
                  <td><span className={`badge ${tx.is_active ? 'badge-active' : 'badge-warn'}`}>{tx.is_active ? 'active' : 'disabled'}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => toggleTax.mutate(tx.id)}>{tx.is_active ? 'Disable' : 'Enable'}</button></td>
                </tr>
              ))}
              {(q.data?.tax_rules ?? []).length === 0 && <tr><td colSpan={6} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No tax codes configured yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'approvals' && (
        <div style={{ display: 'grid', gap: 12 }}>
          <form onSubmit={(e) => { e.preventDefault(); saveApproval.mutate(); }} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <input className="input" style={{ width: 120 }} placeholder="Scope (ALL/po)" value={apScope} onChange={(e) => setApScope(e.target.value)} />
            <input className="input" style={{ flex: 1, minWidth: 160 }} placeholder="Rule Name (e.g. PO > $5,000)" value={apName} onChange={(e) => setApName(e.target.value)} required />
            <input className="input" style={{ width: 100 }} type="number" placeholder="Min $" value={apMin} onChange={(e) => setApMin(e.target.value)} required />
            <input className="input" style={{ width: 160 }} placeholder="Approver Role" value={apRole} onChange={(e) => setApRole(e.target.value)} required />
            <input className="input" style={{ width: 140 }} placeholder="OOO Delegate (opt)" value={apDelegate} onChange={(e) => setApDelegate(e.target.value)} />
            <button className="btn btn-teal" type="submit">Add Rule</button>
          </form>
          <table className="table">
            <thead><tr><th>Scope</th><th>Rule</th><th>Threshold</th><th>Approver / Delegate</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.approval_rules ?? []).map((r) => (
                <tr key={r.id}>
                  <td><span className="badge badge-brand">{r.module_scope}</span></td>
                  <td><strong>{r.rule_name}</strong></td>
                  <td>≥ ${Number(r.min_amount).toLocaleString()}</td>
                  <td>{r.approver_role}{r.backup_delegate ? ` (OOO: ${r.backup_delegate})` : ''}</td>
                  <td><span className={`badge ${r.is_active ? 'badge-active' : 'badge-warn'}`}>{r.is_active ? 'active' : 'paused'}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => toggleApproval.mutate(r.id)}>{r.is_active ? 'Pause' : 'Resume'}</button></td>
                </tr>
              ))}
              {(q.data?.approval_rules ?? []).length === 0 && <tr><td colSpan={6} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No global approval routing rules defined yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'uoms' && (
        <div style={{ display: 'grid', gap: 12 }}>
          <form onSubmit={(e) => { e.preventDefault(); saveUom.mutate(); }} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <input className="input" style={{ width: 100 }} placeholder="Code (BOX)" value={uomCode} onChange={(e) => setUomCode(e.target.value.toUpperCase())} required />
            <input className="input" style={{ flex: 1, minWidth: 160 }} placeholder="Name (Carton Box)" value={uomName} onChange={(e) => setUomName(e.target.value)} required />
            <select className="select" style={{ width: 120 }} value={uomCat} onChange={(e) => setUomCat(e.target.value as typeof uomCat)}>
              <option value="unit">Unit</option><option value="weight">Weight</option><option value="length">Length</option><option value="area">Area</option><option value="volume">Volume</option><option value="time">Time</option>
            </select>
            <input className="input" style={{ width: 110 }} type="number" step="0.0001" placeholder="Factor" value={uomFactor} onChange={(e) => setUomFactor(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Save UOM</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Name</th><th>Category</th><th>Base Conversion Factor</th></tr></thead>
            <tbody>
              {(q.data?.uoms ?? []).map((u) => (
                <tr key={u.id}>
                  <td><code>{u.uom_code}</code></td>
                  <td><strong>{u.uom_name}</strong></td>
                  <td><span className="badge badge-muted">{u.category}</span></td>
                  <td><strong>{Number(u.conversion_factor)}x</strong></td>
                </tr>
              ))}
              {(q.data?.uoms ?? []).length === 0 && <tr><td colSpan={4} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No shared Units of Measure configured yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'holidays' && (
        <div style={{ display: 'grid', gap: 12 }}>
          <form onSubmit={(e) => { e.preventDefault(); saveHoliday.mutate(); }} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <input className="input" style={{ width: 150 }} type="date" value={holDate} onChange={(e) => setHolDate(e.target.value)} required />
            <input className="input" style={{ flex: 1, minWidth: 180 }} placeholder="Holiday Name (e.g. Founders Day)" value={holName} onChange={(e) => setHolName(e.target.value)} required />
            <input className="input" style={{ width: 110 }} placeholder="Region" value={holRegion} onChange={(e) => setHolRegion(e.target.value)} />
            <button className="btn btn-teal" type="submit">Add Holiday</button>
          </form>
          <table className="table">
            <thead><tr><th>Date</th><th>Holiday</th><th>Region</th><th>Action</th></tr></thead>
            <tbody>
              {(q.data?.holidays ?? []).map((h) => (
                <tr key={h.id}>
                  <td><code>{h.holiday_date}</code></td>
                  <td><strong>{h.name}</strong></td>
                  <td><span className="badge badge-muted">{h.region}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delHoliday.mutate(h.id)}>✕</button></td>
                </tr>
              ))}
              {(q.data?.holidays ?? []).length === 0 && <tr><td colSpan={4} style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No company holidays configured yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
