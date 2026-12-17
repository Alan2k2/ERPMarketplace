import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Crown, Download, KeyRound, Megaphone, RefreshCw, Server, ShieldAlert, UserX, Zap } from 'lucide-react';
import { apiRequest } from '../lib/api';
import { BrandingCmsEditor } from './BrandingCmsEditor';

interface SuperAdminOverview {
  metrics: {
    total_tenants: number;
    active_tenants: number;
    suspended_tenants: number;
    total_users: number;
    super_admins: number;
    total_installed_apps: number;
    pending_outbox: number;
    dead_letter_outbox: number;
    total_audit_events: number;
    denied_audit_events: number;
    open_support_messages?: number;
  };
  system_health?: {
    php_version: string;
    laravel_version: string;
    db_driver: string;
    registered_packages: number;
    active_tokens: number;
  };
  tenants: Array<{
    id: number; slug: string; name: string; status: string; currency: string;
    users_count: number; active_apps_count: number; entitlements_count: number; created_at: string;
  }>;
  users: Array<{ id: number; name: string; email: string; is_super_admin: number | boolean; created_at: string }>;
  audit_events: Array<{
    id: number; tenant_id: number | null; actor_user_id: number | null;
    action: string; outcome: string; resource_type: string | null; resource_id: string | null;
    reason: string | null; occurred_at: string;
  }>;
  outbox_events: Array<{
    id: number; tenant_id: number; type: string; status: string; attempts: number;
    last_error: string | null; occurred_at: string;
  }>;
  support_messages?: Array<{
    id: number; tenant_id: number | null; tenant_name: string | null;
    sender_email: string; sender_name: string | null; subject: string;
    message: string; status: string; created_at: string;
  }>;
  announcements?: Array<{
    id: number; title: string; message: string; severity: string; is_active: number | boolean; created_at: string;
  }>;
}

interface SuperAdminConsoleProps {
  currentUserId: number;
  onEnterTenant: (tenant: { id: number; slug: string; name: string; is_owner: boolean }) => void;
}

export function SuperAdminConsole({ currentUserId, onEnterTenant }: SuperAdminConsoleProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'tenants' | 'branding' | 'plans' | 'flags' | 'security' | 'messages' | 'users' | 'announcements' | 'audit' | 'outbox'>('tenants');
  const [planTenantId, setPlanTenantId] = useState('');
  const [planTier, setPlanTier] = useState('Enterprise');
  const [planMaxUsers, setPlanMaxUsers] = useState('100');
  const [planMaxApps, setPlanMaxApps] = useState('40');
  const [planPrice, setPlanPrice] = useState('499');
  const [flagKey, setFlagKey] = useState('');
  const [flagLabel, setFlagLabel] = useState('');
  const [flagPct, setFlagPct] = useState('100');
  const [secType, setSecType] = useState<'block_ip' | 'allow_ip' | 'rate_limit'>('block_ip');
  const [secTarget, setSecTarget] = useState('');
  const [secReason, setSecReason] = useState('');
  const [tenantFilter, setTenantFilter] = useState('');
  const govQ = useQuery({
    queryKey: ['super-admin', 'governance'],
    queryFn: () =>
      apiRequest<{
        tenant_plans: Array<{ id: number; tenant_id: number; tenant_name?: string; plan_tier: string; max_users: number; max_apps: number; monthly_price: string; billing_status: string }>;
        total_mrr: number;
        feature_flags: Array<{ id: number; flag_key: string; label: string; is_enabled: boolean; rollout_pct: number }>;
        security_rules: Array<{ id: number; rule_type: string; target_value: string; reason: string | null; is_active: boolean }>;
      }>('/api/v1/super-admin/governance'),
  });
  const savePlan = useMutation({
    mutationFn: () => apiRequest('/api/v1/super-admin/plans', {
      method: 'POST',
      body: { tenant_id: Number(planTenantId || tenants[0]?.id || 1), plan_tier: planTier, max_users: Number(planMaxUsers), max_apps: Number(planMaxApps), monthly_price: Number(planPrice) },
    }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }); },
  });
  const saveFlag = useMutation({
    mutationFn: () => apiRequest('/api/v1/super-admin/feature-flags', {
      method: 'POST',
      body: { flag_key: flagKey, label: flagLabel, rollout_pct: Number(flagPct) },
    }),
    onSuccess: () => { setFlagKey(''); setFlagLabel(''); qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }); },
  });
  const toggleFlag = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/super-admin/feature-flags/${id}/toggle`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }),
  });
  const addSecRule = useMutation({
    mutationFn: () => apiRequest('/api/v1/super-admin/security-rules', {
      method: 'POST',
      body: { rule_type: secType, target_value: secTarget, reason: secReason || null },
    }),
    onSuccess: () => { setSecTarget(''); setSecReason(''); qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }); },
  });
  const toggleSecRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/super-admin/security-rules/${id}/toggle`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }),
  });
  const delSecRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/super-admin/security-rules/${id}`, { method: 'DELETE' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['super-admin', 'governance'] }),
  });
  const [auditFilter, setAuditFilter] = useState<'ALL' | 'denied' | 'allowed'>('ALL');
  const [notice, setNotice] = useState<string | null>(null);

  // Provision tenant form
  const [newTenantName, setNewTenantName] = useState('');
  const [newCompanyName, setNewCompanyName] = useState('');
  const [newOwnerName, setNewOwnerName] = useState('');
  const [newOwnerEmail, setNewOwnerEmail] = useState('');
  const [newOwnerPass, setNewOwnerPass] = useState('');

  // Broadcast announcement form
  const [annTitle, setAnnTitle] = useState('');
  const [annMsg, setAnnMsg] = useState('');
  const [annSeverity, setAnnSeverity] = useState<'info' | 'warning' | 'critical'>('info');

  const q = useQuery({
    queryKey: ['super-admin', 'overview'],
    queryFn: () => apiRequest<SuperAdminOverview>('/api/v1/super-admin/overview'),
  });

  const createTenant = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/super-admin/tenants', {
        method: 'POST',
        body: {
          tenant_name: newTenantName,
          company_name: newCompanyName || `${newTenantName} HQ`,
          owner_name: newOwnerName,
          owner_email: newOwnerEmail,
          owner_password: newOwnerPass,
        },
      }),
    onSuccess: () => {
      setNotice(`Provisioned new customer workspace '${newTenantName}'!`);
      setNewTenantName(''); setNewCompanyName(''); setNewOwnerName(''); setNewOwnerEmail(''); setNewOwnerPass('');
      qc.invalidateQueries({ queryKey: ['super-admin'] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const setStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'active' | 'suspended' }) =>
      apiRequest(`/api/v1/super-admin/tenants/${id}/status`, { method: 'POST', body: { status } }),
    onSuccess: (_d, vars) => {
      setNotice(`Tenant #${vars.id} status changed to ${vars.status.toUpperCase()}.`);
      qc.invalidateQueries({ queryKey: ['super-admin'] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const entitleAll = useMutation({
    mutationFn: (id: number) => apiRequest<{ apps_count: number }>(`/api/v1/super-admin/tenants/${id}/entitle-all`, { method: 'POST' }),
    onSuccess: (res, id) => {
      setNotice(`Granted all ${res.apps_count} marketplace entitlements to Tenant #${id}.`);
      qc.invalidateQueries({ queryKey: ['super-admin'] });
    },
  });

  const supportAccess = useMutation({
    mutationFn: (id: number) =>
      apiRequest<{ tenant: { id: number; slug: string; name: string; is_owner: boolean } }>(`/api/v1/super-admin/tenants/${id}/support-access`, { method: 'POST' }),
    onSuccess: (res) => onEnterTenant(res.tenant),
  });

  const toggleAdmin = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/super-admin/users/${id}/toggle-super-admin`, { method: 'POST' }),
    onSuccess: () => { setNotice('User platform privilege updated and audited.'); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const revokeSessions = useMutation({
    mutationFn: (id: number) => apiRequest<{ tokens_revoked: number }>(`/api/v1/super-admin/users/${id}/revoke-sessions`, { method: 'POST' }),
    onSuccess: (res) => { setNotice(`Force-logged out user: ${res.tokens_revoked} active token(s) revoked.`); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
  });

  const resetPassword = useMutation({
    mutationFn: ({ id, newPassword }: { id: number; newPassword: string }) =>
      apiRequest(`/api/v1/super-admin/users/${id}/reset-password`, { method: 'POST', body: { new_password: newPassword } }),
    onSuccess: () => { setNotice('User password reset and old sessions revoked.'); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const createAnnouncement = useMutation({
    mutationFn: () => apiRequest('/api/v1/super-admin/announcements', { method: 'POST', body: { title: annTitle, message: annMsg, severity: annSeverity } }),
    onSuccess: () => { setAnnTitle(''); setAnnMsg(''); setNotice('Global broadcast announcement published across all workspaces!'); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
  });

  const toggleAnnouncement = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/super-admin/announcements/${id}/toggle`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['super-admin'] }),
  });

  const dispatchAll = useMutation({
    mutationFn: () => apiRequest<{ stats: { dispatched: number; failed: number } }>('/api/v1/super-admin/outbox/dispatch-all', { method: 'POST' }),
    onSuccess: (res) => { setNotice(`Global Outbox dispatched: ${res.stats.dispatched} published, ${res.stats.failed} failed.`); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
  });

  const retryDeadLetter = useMutation({
    mutationFn: () => apiRequest<{ reset_count: number }>('/api/v1/super-admin/outbox/retry-dead-letter', { method: 'POST' }),
    onSuccess: (res) => { setNotice(`Reset & retried ${res.reset_count} failed/dead-letter event(s).`); qc.invalidateQueries({ queryKey: ['super-admin'] }); },
  });

  const resolveMsg = useMutation({
    mutationFn: ({ id, reactivate }: { id: number; reactivate: boolean }) =>
      apiRequest(`/api/v1/super-admin/support-messages/${id}/resolve`, { method: 'POST', body: { reactivate_tenant: reactivate } }),
    onSuccess: (_d, vars) => {
      setNotice(vars.reactivate ? 'Message resolved and customer tenant reactivated!' : 'Support message marked resolved.');
      qc.invalidateQueries({ queryKey: ['super-admin'] });
    },
  });

  const m = q.data?.metrics;
  const health = q.data?.system_health;
  const tenants = (q.data?.tenants ?? []).filter(
    (t) => !tenantFilter.trim() || `${t.name} ${t.slug} ${t.id}`.toLowerCase().includes(tenantFilter.toLowerCase()),
  );
  const users = q.data?.users ?? [];
  const audit = (q.data?.audit_events ?? []).filter((e) => auditFilter === 'ALL' || e.outcome === auditFilter);
  const outbox = q.data?.outbox_events ?? [];
  const supportMessages = q.data?.support_messages ?? [];
  const announcements = q.data?.announcements ?? [];

  function exportAuditCsv() {
    const rows = [
      ['ID', 'Occurred At', 'Tenant ID', 'Actor User ID', 'Action', 'Outcome', 'Reason'],
      ...audit.map((e) => [e.id, e.occurred_at, e.tenant_id ?? 'global', e.actor_user_id ?? '', e.action, e.outcome, e.reason ?? '']),
    ];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'boltoni-global-audit-log.csv';
    a.click();
    URL.revokeObjectURL(url);
  }

  return (
    <div>
      <div className="card-header">
        <div>
          <div style={{ display: 'inline-flex', alignItems: 'center', gap: 6, marginBottom: 4 }}>
            <span className="badge badge-brand"><Crown size={11} style={{ marginRight: 4 }} /> Platform Owner</span>
            <span className="badge badge-muted">Global SaaS Control Plane</span>
          </div>
          <h2 className="card-title" style={{ fontSize: 21 }}>Boltoni Super Admin Control Center</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Provision tenants, enforce suspensions, force-logout sessions, broadcast global announcements, and monitor platform health.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <button className="btn btn-outline" onClick={() => retryDeadLetter.mutate()} disabled={retryDeadLetter.isPending}>
            <RefreshCw size={14} /> Retry Dead-Letter
          </button>
          <button className="btn btn-teal" onClick={() => dispatchAll.mutate()} disabled={dispatchAll.isPending}>
            <Zap size={14} /> Dispatch Global Outbox
          </button>
        </div>
      </div>

      {notice && <div className={`alert ${notice.startsWith('Error:') ? 'alert-error' : 'alert-success'}`}>{notice}</div>}

      {health && (
        <div className="card" style={{ padding: '12px 18px', display: 'flex', flexWrap: 'wrap', gap: 18, alignItems: 'center', fontSize: 12.5 }}>
          <strong style={{ display: 'inline-flex', alignItems: 'center', gap: 6, color: 'var(--brand-red)' }}><Server size={14} /> System Health:</strong>
          <span>PHP <strong>{health.php_version}</strong></span>
          <span>Laravel <strong>{health.laravel_version}</strong></span>
          <span>DB Driver: <strong>{health.db_driver.toUpperCase()}</strong></span>
          <span>Packages Online: <strong>{health.registered_packages}</strong></span>
          <span>Active Auth Tokens: <strong>{health.active_tokens}</strong></span>
        </div>
      )}

      {m && (
        <div className="kpi-grid">
          <div className="kpi-card">
            <div className="kpi-label">Total Customer Tenants</div>
            <div className="kpi-value">{m.total_tenants}</div>
            <div className="kpi-sub">{m.active_tenants} active • {m.suspended_tenants} suspended</div>
          </div>
          <div className="kpi-card navy">
            <div className="kpi-label">Global Platform Users</div>
            <div className="kpi-value">{m.total_users}</div>
            <div className="kpi-sub">{m.super_admins} Super Admin(s)</div>
          </div>
          <div className="kpi-card indigo">
            <div className="kpi-label">Installed App Instances</div>
            <div className="kpi-value">{m.total_installed_apps}</div>
            <div className="kpi-sub">{m.pending_outbox} pending • {m.dead_letter_outbox} dead-letter</div>
          </div>
          <div className="kpi-card amber">
            <div className="kpi-label">Security & Appeals <ShieldAlert size={14} color="#d97706" /></div>
            <div className="kpi-value">{m.open_support_messages ?? 0} Open Appeals</div>
            <div className="kpi-sub">{m.denied_audit_events} denied of {m.total_audit_events} audit events</div>
          </div>
        </div>
      )}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'tenants' ? 'active' : ''}`} onClick={() => setTab('tenants')}>Tenants ({tenants.length})</button>
        <button className={`tab-btn ${tab === 'branding' ? 'active' : ''}`} onClick={() => setTab('branding')}>Branding &amp; Login CMS</button>
        <button className={`tab-btn ${tab === 'plans' ? 'active' : ''}`} onClick={() => setTab('plans')}>Plans &amp; MRR</button>
        <button className={`tab-btn ${tab === 'flags' ? 'active' : ''}`} onClick={() => setTab('flags')}>Feature Flags</button>
        <button className={`tab-btn ${tab === 'security' ? 'active' : ''}`} onClick={() => setTab('security')}>IP Security / WAF</button>
        <button className={`tab-btn ${tab === 'messages' ? 'active' : ''}`} onClick={() => setTab('messages')}>Appeals Inbox ({m?.open_support_messages ?? 0})</button>
        <button className={`tab-btn ${tab === 'users' ? 'active' : ''}`} onClick={() => setTab('users')}>Global Users ({users.length})</button>
        <button className={`tab-btn ${tab === 'announcements' ? 'active' : ''}`} onClick={() => setTab('announcements')}>Broadcasts ({announcements.length})</button>
        <button className={`tab-btn ${tab === 'audit' ? 'active' : ''}`} onClick={() => setTab('audit')}>Security Audit ({audit.length})</button>
        <button className={`tab-btn ${tab === 'outbox' ? 'active' : ''}`} onClick={() => setTab('outbox')}>Outbox Bus ({outbox.length})</button>
      </div>

      {tab === 'tenants' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 12 }}>Provision New Customer Tenant</h3>
            <form onSubmit={(e) => { e.preventDefault(); createTenant.mutate(); }} className="grid-3">
              <input className="input" placeholder="Tenant / Workspace Name" value={newTenantName} onChange={(e) => setNewTenantName(e.target.value)} required />
              <input className="input" placeholder="Primary Company Name" value={newCompanyName} onChange={(e) => setNewCompanyName(e.target.value)} />
              <input className="input" placeholder="Owner Full Name" value={newOwnerName} onChange={(e) => setNewOwnerName(e.target.value)} required />
              <input className="input" type="email" placeholder="owner@customer.com" value={newOwnerEmail} onChange={(e) => setNewOwnerEmail(e.target.value)} required />
              <input className="input" type="password" minLength={8} placeholder="Temp Password (8+ chars)" value={newOwnerPass} onChange={(e) => setNewOwnerPass(e.target.value)} required />
              <button className="btn btn-teal" type="submit" disabled={createTenant.isPending}>Provision Tenant</button>
            </form>
          </div>
          <div className="card">
            <div style={{ marginBottom: 14 }}>
              <input className="input" style={{ maxWidth: 340 }} placeholder="Search customer tenants by name or slug..." value={tenantFilter} onChange={(e) => setTenantFilter(e.target.value)} />
            </div>
            <table className="table">
              <thead><tr><th>ID</th><th>Workspace / Tenant</th><th>Users</th><th>Active Apps</th><th>Status</th><th>Owner Actions</th></tr></thead>
              <tbody>
                {tenants.map((t) => (
                  <tr key={t.id}>
                    <td><code>#{t.id}</code></td>
                    <td><strong>{t.name}</strong><div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{t.slug} • {t.currency}</div></td>
                    <td>{t.users_count}</td>
                    <td>{t.active_apps_count} / {t.entitlements_count} entitled</td>
                    <td><span className={`badge ${t.status === 'active' ? 'badge-active' : 'badge-danger'}`}>{t.status}</span></td>
                    <td>
                      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                        <button className="btn btn-teal" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => supportAccess.mutate(t.id)}>Enter Workspace</button>
                        <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => entitleAll.mutate(t.id)}>Grant All Apps</button>
                        {t.status === 'active' ? (
                          <button className="btn btn-danger" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => setStatus.mutate({ id: t.id, status: 'suspended' })}>Suspend</button>
                        ) : (
                          <button className="btn btn-primary" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => setStatus.mutate({ id: t.id, status: 'active' })}>Activate</button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'messages' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 14 }}>Messages from Suspended Accounts</h3>
          <table className="table">
            <thead><tr><th>Sender</th><th>Tenant</th><th>Message</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {supportMessages.length === 0 ? (
                <tr><td colSpan={5} style={{ textAlign: 'center', color: 'var(--slate-500)' }}>No suspension appeal messages yet.</td></tr>
              ) : (
                supportMessages.map((msg) => (
                  <tr key={msg.id}>
                    <td><strong>{msg.sender_name || msg.sender_email}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{msg.sender_email}</div></td>
                    <td>{msg.tenant_name ? `${msg.tenant_name} (#${msg.tenant_id})` : '—'}</td>
                    <td style={{ maxWidth: 360 }}>{msg.message}</td>
                    <td><span className={`badge ${msg.status === 'resolved' ? 'badge-active' : 'badge-danger'}`}>{msg.status}</span></td>
                    <td>
                      {msg.status !== 'resolved' ? (
                        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                          {msg.tenant_id && <button className="btn btn-teal" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => resolveMsg.mutate({ id: msg.id, reactivate: true })}>Resolve & Reactivate</button>}
                          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => resolveMsg.mutate({ id: msg.id, reactivate: false })}>Mark Resolved</button>
                        </div>
                      ) : <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>Resolved</span>}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'users' && (
        <div className="card">
          <table className="table">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Platform Role</th><th>Security Actions</th></tr></thead>
            <tbody>
              {users.map((u) => {
                const isSa = Boolean(u.is_super_admin);
                return (
                  <tr key={u.id}>
                    <td><code>#{u.id}</code></td>
                    <td><strong>{u.name}</strong></td>
                    <td>{u.email}</td>
                    <td><span className={`badge ${isSa ? 'badge-brand' : 'badge-muted'}`}>{isSa ? 'Super Admin' : 'Standard User'}</span></td>
                    <td>
                      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                        {u.id !== currentUserId && (
                          <>
                            <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => toggleAdmin.mutate(u.id)}>
                              {isSa ? 'Revoke Admin' : 'Make Admin'}
                            </button>
                            <button className="btn btn-danger" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => revokeSessions.mutate(u.id)}>
                              <UserX size={12} /> Force Logout
                            </button>
                            <button
                              className="btn btn-outline"
                              style={{ padding: '4px 9px', fontSize: 11.5 }}
                              onClick={() => {
                                const pw = window.prompt(`Enter new temporary password (8+ chars) for ${u.email}:`);
                                if (pw && pw.length >= 8) resetPassword.mutate({ id: u.id, newPassword: pw });
                              }}
                            >
                              <KeyRound size={12} /> Reset Password
                            </button>
                          </>
                        )}
                        {u.id === currentUserId && <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>Current Owner</span>}
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'announcements' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 12 }}><Megaphone size={16} style={{ marginRight: 6, verticalAlign: 'middle' }} /> Publish Global Platform Announcement</h3>
            <form onSubmit={(e) => { e.preventDefault(); createAnnouncement.mutate(); }} className="grid-3">
              <input className="input" placeholder="Headline (e.g. Scheduled Maintenance)" value={annTitle} onChange={(e) => setAnnTitle(e.target.value)} required />
              <input className="input" placeholder="Message visible across all tenant workspaces..." value={annMsg} onChange={(e) => setAnnMsg(e.target.value)} required />
              <div style={{ display: 'flex', gap: 8 }}>
                <select className="select" value={annSeverity} onChange={(e) => setAnnSeverity(e.target.value as 'info' | 'warning' | 'critical')}>
                  <option value="info">Info</option>
                  <option value="warning">Warning</option>
                  <option value="critical">Critical</option>
                </select>
                <button className="btn btn-teal" type="submit">Broadcast</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Title</th><th>Message</th><th>Severity</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {announcements.map((a) => (
                  <tr key={a.id}>
                    <td><strong>{a.title}</strong></td>
                    <td>{a.message}</td>
                    <td><span className={`badge ${a.severity === 'critical' ? 'badge-danger' : a.severity === 'warning' ? 'badge-warn' : 'badge-brand'}`}>{a.severity}</span></td>
                    <td><span className={`badge ${a.is_active ? 'badge-active' : 'badge-muted'}`}>{a.is_active ? 'Live' : 'Hidden'}</span></td>
                    <td><button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => toggleAnnouncement.mutate(a.id)}>{a.is_active ? 'Hide' : 'Show'}</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'audit' && (
        <div className="card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14, flexWrap: 'wrap', gap: 8 }}>
            <div style={{ display: 'flex', gap: 8 }}>
              {(['ALL', 'denied', 'allowed'] as const).map((f) => (
                <button key={f} className={`btn ${auditFilter === f ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '5px 12px', fontSize: 12 }} onClick={() => setAuditFilter(f)}>
                  {f === 'ALL' ? 'All Events' : f.toUpperCase()}
                </button>
              ))}
            </div>
            <button className="btn btn-outline" onClick={exportAuditCsv}><Download size={14} /> Export Audit CSV</button>
          </div>
          <table className="table">
            <thead><tr><th>Time (UTC)</th><th>Tenant</th><th>Action</th><th>Outcome</th><th>Reason</th></tr></thead>
            <tbody>
              {audit.map((ev) => (
                <tr key={ev.id}>
                  <td style={{ fontSize: 12 }}>{new Date(ev.occurred_at).toLocaleString()}</td>
                  <td>{ev.tenant_id ? `#${ev.tenant_id}` : 'Global'}</td>
                  <td><code>{ev.action}</code></td>
                  <td><span className={`badge ${ev.outcome === 'allowed' ? 'badge-active' : 'badge-danger'}`}>{ev.outcome}</span></td>
                  <td>{ev.reason ?? '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'branding' && <BrandingCmsEditor />}

      {tab === 'plans' && (
        <div className="card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
            <h3 className="card-title" style={{ margin: 0 }}>SaaS Subscription Plans & Quotas</h3>
            <span className="badge badge-active" style={{ fontSize: 13 }}>Platform MRR: ${(govQ.data?.total_mrr ?? 0).toLocaleString()}</span>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); savePlan.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={planTenantId} onChange={(e) => setPlanTenantId(e.target.value)} required>
              <option value="">Select tenant...</option>
              {tenants.map((t) => <option key={t.id} value={t.id}>#{t.id} — {t.name}</option>)}
            </select>
            <select className="select" value={planTier} onChange={(e) => setPlanTier(e.target.value)}>
              <option value="Starter">Starter</option><option value="Growth">Growth</option><option value="Enterprise">Enterprise</option><option value="Unlimited">Unlimited</option>
            </select>
            <input className="input" type="number" placeholder="Monthly Price ($)" value={planPrice} onChange={(e) => setPlanPrice(e.target.value)} required />
            <input className="input" type="number" placeholder="Max Users" value={planMaxUsers} onChange={(e) => setPlanMaxUsers(e.target.value)} required />
            <input className="input" type="number" placeholder="Max Apps" value={planMaxApps} onChange={(e) => setPlanMaxApps(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Assign Plan</button>
          </form>
          <table className="table">
            <thead><tr><th>Tenant</th><th>Plan Tier</th><th>Quotas</th><th>MRR</th><th>Status</th></tr></thead>
            <tbody>
              {(govQ.data?.tenant_plans ?? []).map((p) => (
                <tr key={p.id}>
                  <td><strong>{p.tenant_name || `Tenant #${p.tenant_id}`}</strong></td>
                  <td><span className="badge badge-brand">{p.plan_tier}</span></td>
                  <td>{p.max_users} users • {p.max_apps} apps</td>
                  <td><strong>${Number(p.monthly_price).toLocaleString()}/mo</strong></td>
                  <td><span className="badge badge-active">{p.billing_status}</span></td>
                </tr>
              ))}
              {(govQ.data?.tenant_plans ?? []).length === 0 && <tr><td colSpan={5} style={{ color: 'var(--slate-500)' }}>No tenant plans assigned yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'flags' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Global Feature Flags & Emergency Kill-Switches</h3>
          <form onSubmit={(e) => { e.preventDefault(); saveFlag.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Flag Key (e.g. ai_copilot)" value={flagKey} onChange={(e) => setFlagKey(e.target.value)} required />
            <input className="input" placeholder="Label (e.g. AI Executive Copilot)" value={flagLabel} onChange={(e) => setFlagLabel(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" min={0} max={100} placeholder="Rollout %" value={flagPct} onChange={(e) => setFlagPct(e.target.value)} />
              <button className="btn btn-teal" type="submit">Save Flag</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Key</th><th>Label</th><th>Rollout</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(govQ.data?.feature_flags ?? []).map((f) => (
                <tr key={f.id}>
                  <td><code>{f.flag_key}</code></td>
                  <td><strong>{f.label}</strong></td>
                  <td>{f.rollout_pct}%</td>
                  <td><span className={`badge ${f.is_enabled ? 'badge-active' : 'badge-danger'}`}>{f.is_enabled ? 'ENABLED' : 'KILLED'}</span></td>
                  <td><button className="btn btn-outline" style={{ padding: '3px 9px', fontSize: 11.5 }} onClick={() => toggleFlag.mutate(f.id)}>{f.is_enabled ? 'Disable' : 'Enable'}</button></td>
                </tr>
              ))}
              {(govQ.data?.feature_flags ?? []).length === 0 && <tr><td colSpan={5} style={{ color: 'var(--slate-500)' }}>No global feature flags configured yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'security' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Platform IP Blocklist / Allowlist & WAF Rate-Guard</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSecRule.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <select className="select" value={secType} onChange={(e) => setSecType(e.target.value as typeof secType)}>
              <option value="block_ip">Block IP / CIDR</option><option value="allow_ip">Allow IP / CIDR</option><option value="rate_limit">Rate Limit Override</option>
            </select>
            <input className="input" placeholder="Target (e.g. 185.220.101.0/24)" value={secTarget} onChange={(e) => setSecTarget(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Reason (optional)" value={secReason} onChange={(e) => setSecReason(e.target.value)} />
              <button className="btn btn-danger" type="submit">Add Rule</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Rule Type</th><th>Target</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              {(govQ.data?.security_rules ?? []).map((r) => (
                <tr key={r.id}>
                  <td><span className={`badge ${r.rule_type === 'block_ip' ? 'badge-danger' : 'badge-active'}`}>{r.rule_type}</span></td>
                  <td><code>{r.target_value}</code></td>
                  <td style={{ fontSize: 12 }}>{r.reason ?? '—'}</td>
                  <td><span className={`badge ${r.is_active ? 'badge-active' : 'badge-muted'}`}>{r.is_active ? 'active' : 'paused'}</span></td>
                  <td style={{ display: 'flex', gap: 4 }}>
                    <button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => toggleSecRule.mutate(r.id)}>{r.is_active ? 'Pause' : 'Enable'}</button>
                    <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delSecRule.mutate(r.id)}>✕</button>
                  </td>
                </tr>
              ))}
              {(govQ.data?.security_rules ?? []).length === 0 && <tr><td colSpan={5} style={{ color: 'var(--slate-500)' }}>No WAF / IP security rules configured yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'outbox' && (
        <div className="card">
          <table className="table">
            <thead><tr><th>ID</th><th>Tenant</th><th>Event Type</th><th>Status</th><th>Attempts</th><th>Time</th></tr></thead>
            <tbody>
              {outbox.map((ev) => (
                <tr key={ev.id}>
                  <td><code>#{ev.id}</code></td>
                  <td>#{ev.tenant_id}</td>
                  <td><code>{ev.type}</code></td>
                  <td><span className={`badge ${ev.status === 'published' ? 'badge-active' : ev.status === 'dead_letter' ? 'badge-danger' : 'badge-warn'}`}>{ev.status}</span></td>
                  <td>{ev.attempts}</td>
                  <td style={{ fontSize: 12 }}>{new Date(ev.occurred_at).toLocaleString()}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
