import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../lib/api';

interface DeveloperConsoleProps {
  tenantId: number | null;
  companyId: number | null;
}

export function DeveloperConsole({ tenantId, companyId }: DeveloperConsoleProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'overview' | 'diagnostics' | 'snippets' | 'apis' | 'errors' | 'database' | 'config'>('overview');
  const [snipName, setSnipName] = useState('');
  const [snipCat, setSnipCat] = useState('diagnostics');
  const [snipSql, setSnipSql] = useState('SELECT id, slug, name, status FROM tenants LIMIT 20');
  const [notice, setNotice] = useState<string | null>(null);

  // API Manager & Tester
  const [routeSearch, setRouteSearch] = useState('');
  const [testMethod, setTestMethod] = useState<'GET' | 'POST' | 'DELETE'>('GET');
  const [testUri, setTestUri] = useState('/api/v1/dev/overview');
  const [testBody, setTestBody] = useState('{}');
  const [testResult, setTestResult] = useState<{ status: string; ms: number; body: string } | null>(null);
  const [testingApi, setTestingApi] = useState(false);

  // Database Explorer
  const [tableSearch, setTableSearch] = useState('');
  const [selectedTable, setSelectedTable] = useState<string | null>(null);
  const [sqlQuery, setSqlQuery] = useState('SELECT id, name, email, is_super_admin, is_developer FROM users LIMIT 20');
  const [sqlResult, setSqlResult] = useState<{ rows: Array<Record<string, unknown>>; count: number; elapsed_ms: number } | null>(null);
  const [sqlError, setSqlError] = useState<string | null>(null);

  // System Config
  const [cfgKey, setCfgKey] = useState('');
  const [cfgCat, setCfgCat] = useState('architecture');
  const [cfgVal, setCfgVal] = useState('');
  const [cfgDesc, setCfgDesc] = useState('');

  const overviewQ = useQuery({
    queryKey: ['dev', 'overview'],
    queryFn: () =>
      apiRequest<{
        runtime: {
          php_version: string;
          laravel_version: string;
          environment: string;
          debug_mode: boolean;
          db_driver: string;
          db_database: string;
          cache_driver: string;
          queue_driver: string;
          memory_mb: number;
          server_time_utc: string;
        };
        metrics: {
          packages_count: number;
          api_routes_count: number;
          db_tables_count: number;
          open_frontend_errors: number;
          pending_outbox: number;
          dead_letter_outbox: number;
        };
      }>('/api/v1/dev/overview'),
  });

  const archQ = useQuery({
    queryKey: ['dev', 'architecture'],
    queryFn: () =>
      apiRequest<{
        architecture_style: string;
        isolation_model: string;
        event_fabric: string;
        packages: Array<{
          id: string;
          name: string;
          sku: string;
          version: string;
          description: string;
          entry: string | null;
          provides: string[];
          optionalIntegrations: string[];
        }>;
      }>('/api/v1/dev/architecture'),
    enabled: tab === 'overview',
  });

  const routesQ = useQuery({
    queryKey: ['dev', 'routes'],
    queryFn: () =>
      apiRequest<{
        total: number;
        routes: Array<{ methods: string[]; uri: string; group: string; action: string; middleware: string[] }>;
      }>('/api/v1/dev/routes'),
    enabled: tab === 'apis',
  });

  const errorsQ = useQuery({
    queryKey: ['dev', 'errors'],
    queryFn: () =>
      apiRequest<{
        open_count: number;
        data: Array<{
          id: number;
          error_type: string;
          message: string;
          stack_trace: string | null;
          page_url: string | null;
          component: string | null;
          browser_info: string | null;
          status: string;
          created_at: string;
        }>;
      }>('/api/v1/dev/frontend-errors'),
    enabled: tab === 'errors',
  });

  const dbQ = useQuery({
    queryKey: ['dev', 'database'],
    queryFn: () =>
      apiRequest<{
        connection: { default: string; driver: string; database: string; host: string };
        tables: Array<{ name: string; rows: number }>;
      }>('/api/v1/dev/database'),
    enabled: tab === 'database',
  });

  const tableInspectQ = useQuery({
    queryKey: ['dev', 'database', 'table', selectedTable],
    queryFn: () =>
      apiRequest<{
        table: string;
        columns: Array<{ name: string; type_name?: string; type?: string; nullable?: boolean }>;
        sample_rows: Array<Record<string, unknown>>;
        total_rows: number;
      }>(`/api/v1/dev/database/table/${selectedTable}`),
    enabled: tab === 'database' && selectedTable !== null,
  });

  const settingsQ = useQuery({
    queryKey: ['dev', 'settings'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; setting_key: string; category: string; setting_value: string; description: string | null }>;
      }>('/api/v1/dev/settings'),
    enabled: tab === 'config',
  });

  const clearCache = useMutation({
    mutationFn: () => apiRequest<{ message: string }>('/api/v1/dev/maintenance/clear-cache', { method: 'POST' }),
    onSuccess: (r) => setNotice(r.message),
  });

  const runMigrate = useMutation({
    mutationFn: () => apiRequest<{ output: string }>('/api/v1/dev/database/migrate', { method: 'POST' }),
    onSuccess: (r) => {
      setNotice(`Migrations executed: ${r.output || 'Nothing to migrate.'}`);
      qc.invalidateQueries({ queryKey: ['dev'] });
    },
  });

  const resolveError = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/dev/frontend-errors/${id}/resolve`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['dev'] }),
  });

  const clearResolved = useMutation({
    mutationFn: () => apiRequest('/api/v1/dev/frontend-errors/resolved', { method: 'DELETE' }),
    onSuccess: () => {
      setNotice('Resolved frontend error logs purged.');
      qc.invalidateQueries({ queryKey: ['dev'] });
    },
  });

  const simulateError = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/telemetry/frontend-error', {
        method: 'POST',
        body: {
          error_type: 'simulated_test_error',
          message: 'Test TypeError: Cannot read properties of undefined (reading "ledgerBalance")',
          stack_trace: 'at DeveloperConsole.tsx:142:18\nat executeTest (BoltoniShell.tsx:88:4)',
          page_url: window.location.href,
          component: 'DeveloperConsole',
          tenant_id: tenantId,
        },
      }),
    onSuccess: () => {
      setNotice('Simulated frontend error captured and logged.');
      qc.invalidateQueries({ queryKey: ['dev'] });
    },
  });

  const saveSetting = useMutation({
    mutationFn: (payload: { setting_key: string; category: string; setting_value: string; description?: string }) =>
      apiRequest('/api/v1/dev/settings', { method: 'POST', body: payload }),
    onSuccess: () => {
      setCfgKey('');
      setCfgVal('');
      setCfgDesc('');
      setNotice('System configuration setting saved.');
      qc.invalidateQueries({ queryKey: ['dev', 'settings'] });
    },
  });

  const diagQ = useQuery({
    queryKey: ['dev', 'diagnostics'],
    queryFn: () =>
      apiRequest<{
        health_score: number;
        db_latency_ms: number;
        checks: Array<{ name: string; status: string; detail: string }>;
        outbox_events: Array<{ id: number; tenant_id: number; type: string; status: string; attempts: number; last_error: string | null }>;
        sql_snippets: Array<{ id: number; name: string; category: string; sql_query: string }>;
      }>('/api/v1/dev/diagnostics'),
    enabled: tab === 'diagnostics' || tab === 'snippets',
  });

  const retryOutbox = useMutation({
    mutationFn: () => apiRequest<{ requeued: number }>('/api/v1/dev/outbox/retry', { method: 'POST' }),
    onSuccess: (res) => { setNotice(`Requeued ${res.requeued} failed/dead-letter outbox event(s).`); qc.invalidateQueries({ queryKey: ['dev'] }); },
  });

  const saveSnippet = useMutation({
    mutationFn: () => apiRequest('/api/v1/dev/sql-snippets', { method: 'POST', body: { name: snipName, category: snipCat, sql_query: snipSql } }),
    onSuccess: () => { setSnipName(''); setNotice('Read-only SQL snippet saved.'); qc.invalidateQueries({ queryKey: ['dev', 'diagnostics'] }); },
  });

  const delSnippet = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/dev/sql-snippets/${id}`, { method: 'DELETE' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['dev', 'diagnostics'] }),
  });

  async function runApiTest() {
    setTestingApi(true);
    const t0 = performance.now();
    try {
      let parsedBody: unknown = undefined;
      if (testMethod !== 'GET' && testBody.trim() !== '') {
        parsedBody = JSON.parse(testBody);
      }
      const res = await apiRequest(testUri, {
        method: testMethod,
        body: parsedBody,
        context: tenantId ? { tenantId, companyId: companyId ?? undefined } : undefined,
      });
      setTestResult({
        status: '200 OK',
        ms: Math.round(performance.now() - t0),
        body: JSON.stringify(res, null, 2),
      });
    } catch (err) {
      setTestResult({
        status: 'ERROR',
        ms: Math.round(performance.now() - t0),
        body: err instanceof Error ? err.message : String(err),
      });
    } finally {
      setTestingApi(false);
    }
  }

  async function executeSql() {
    setSqlError(null);
    try {
      const res = await apiRequest<{ rows: Array<Record<string, unknown>>; count: number; elapsed_ms: number }>(
        '/api/v1/dev/database/query',
        { method: 'POST', body: { sql: sqlQuery } },
      );
      setSqlResult(res);
    } catch (err) {
      setSqlError(err instanceof Error ? err.message : 'Query failed.');
    }
  }

  const rt = overviewQ.data?.runtime;
  const m = overviewQ.data?.metrics;
  const filteredRoutes = (routesQ.data?.routes ?? []).filter(
    (r) => !routeSearch || r.uri.toLowerCase().includes(routeSearch.toLowerCase()) || r.group.toLowerCase().includes(routeSearch.toLowerCase()),
  );
  const filteredTables = (dbQ.data?.tables ?? []).filter(
    (t) => !tableSearch || t.name.toLowerCase().includes(tableSearch.toLowerCase()),
  );

  return (
    <div>
      <div className="card-header" style={{ marginBottom: 16 }}>
        <div>
          <span className="badge badge-brand" style={{ marginBottom: 6 }}>Boltoni Engineering & DevOps Portal</span>
          <h1 style={{ margin: 0, fontSize: 22 }}>Developer Architecture & System Control Dashboard</h1>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Inspect & test all REST APIs, monitor live frontend JS/React errors, explore databases, and configure system architecture.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <button className="btn btn-outline" onClick={() => clearCache.mutate()} disabled={clearCache.isPending}>
            Clear Cache
          </button>
          <button className="btn btn-teal" onClick={() => runMigrate.mutate()} disabled={runMigrate.isPending}>
            Run DB Migrations
          </button>
        </div>
      </div>

      {notice && (
        <div className="alert alert-success" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <span>{notice}</span>
          <button className="btn btn-outline" style={{ padding: '2px 8px' }} onClick={() => setNotice(null)}>Dismiss</button>
        </div>
      )}

      <div className="kpi-grid">
        <div className="kpi-card">
          <div className="kpi-label">Registered API Routes</div>
          <div className="kpi-value">{m?.api_routes_count ?? '—'}</div>
          <div className="kpi-sub">{m?.packages_count ?? 0} Composer ERP packages</div>
        </div>
        <div className="kpi-card navy">
          <div className="kpi-label">Database Tables</div>
          <div className="kpi-value">{m?.db_tables_count ?? '—'}</div>
          <div className="kpi-sub">Driver: {rt?.db_driver ?? '—'} • {rt?.memory_mb ?? 0} MB RAM</div>
        </div>
        <div className="kpi-card amber">
          <div className="kpi-label">Open Frontend Errors</div>
          <div className="kpi-value">{m?.open_frontend_errors ?? 0}</div>
          <div className="kpi-sub">Auto-captured from React & window</div>
        </div>
        <div className="kpi-card indigo">
          <div className="kpi-label">Runtime Stack</div>
          <div className="kpi-value">PHP {rt?.php_version ?? '—'}</div>
          <div className="kpi-sub">Laravel {rt?.laravel_version ?? '—'} • {rt?.environment ?? 'local'}</div>
        </div>
      </div>

      <div className="tabs">
        {([
          { id: 'overview', label: 'Architecture & Packages' },
          { id: 'diagnostics', label: 'Diagnostics & Outbox' },
          { id: 'snippets', label: 'SQL Snippets Library' },
          { id: 'apis', label: `API Manager & Tester (${m?.api_routes_count ?? 0})` },
          { id: 'errors', label: `Frontend Errors (${m?.open_frontend_errors ?? 0})` },
          { id: 'database', label: `Database & SQL Explorer (${m?.db_tables_count ?? 0})` },
          { id: 'config', label: 'System & DB Config' },
        ] as const).map((t) => (
          <button key={t.id} className={`tab-btn ${tab === t.id ? 'active' : ''}`} onClick={() => setTab(t.id)}>
            {t.label}
          </button>
        ))}
      </div>

      {tab === 'overview' && (
        <div>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 10 }}>System Architecture Blueprint</h3>
            <div className="grid-3" style={{ fontSize: 13 }}>
              <div><strong>Architecture Style:</strong><div style={{ color: 'var(--slate-500)', marginTop: 3 }}>{archQ.data?.architecture_style}</div></div>
              <div><strong>Multi-Tenant Isolation:</strong><div style={{ color: 'var(--slate-500)', marginTop: 3 }}>{archQ.data?.isolation_model}</div></div>
              <div><strong>Event Fabric:</strong><div style={{ color: 'var(--slate-500)', marginTop: 3 }}>{archQ.data?.event_fabric}</div></div>
            </div>
          </div>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 12 }}>Modular Monolith Package Registry ({(archQ.data?.packages ?? []).length} Packages)</h3>
            <table className="table">
              <thead><tr><th>Package ID</th><th>Name</th><th>SKU</th><th>Version</th><th>Provides</th><th>Integrations</th></tr></thead>
              <tbody>
                {(archQ.data?.packages ?? []).map((p) => (
                  <tr key={p.id}>
                    <td><code>{p.id}</code></td>
                    <td><strong>{p.name}</strong></td>
                    <td><code>{p.sku}</code></td>
                    <td>v{p.version}</td>
                    <td style={{ fontSize: 11.5 }}>{p.provides.join(', ') || 'core'}</td>
                    <td style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{p.optionalIntegrations.join(', ') || '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'apis' && (
        <div className="grid-2">
          <div className="card">
            <div className="card-header">
              <h3 className="card-title">Live API Route Explorer</h3>
              <input className="input" style={{ width: 200 }} placeholder="Filter URI or package..." value={routeSearch} onChange={(e) => setRouteSearch(e.target.value)} />
            </div>
            <div style={{ maxHeight: 480, overflowY: 'auto' }}>
              <table className="table">
                <thead><tr><th>Method</th><th>Endpoint URI</th><th>Group</th><th>Test</th></tr></thead>
                <tbody>
                  {filteredRoutes.map((r, i) => (
                    <tr key={`${r.uri}-${i}`}>
                      <td><span className={`badge ${r.methods.includes('GET') ? 'badge-active' : r.methods.includes('DELETE') ? 'badge-danger' : 'badge-warn'}`}>{r.methods.join('|')}</span></td>
                      <td><code style={{ fontSize: 11.5 }}>{r.uri}</code></td>
                      <td>{r.group}</td>
                      <td>
                        <button
                          className="btn btn-outline"
                          style={{ padding: '2px 7px', fontSize: 11 }}
                          onClick={() => {
                            setTestMethod((r.methods[0] as 'GET' | 'POST' | 'DELETE') || 'GET');
                            setTestUri(r.uri);
                          }}
                        >
                          Load
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 12 }}>Interactive API Endpoint Tester</h3>
            <div style={{ display: 'grid', gap: 8, marginBottom: 12 }}>
              <div style={{ display: 'flex', gap: 8 }}>
                <select className="select" style={{ width: 110 }} value={testMethod} onChange={(e) => setTestMethod(e.target.value as 'GET' | 'POST' | 'DELETE')}>
                  <option value="GET">GET</option>
                  <option value="POST">POST</option>
                  <option value="DELETE">DELETE</option>
                </select>
                <input className="input" value={testUri} onChange={(e) => setTestUri(e.target.value)} />
                <button className="btn btn-teal" onClick={runApiTest} disabled={testingApi}>
                  {testingApi ? 'Sending...' : 'Send'}
                </button>
              </div>
              {testMethod !== 'GET' && (
                <textarea
                  className="input"
                  rows={4}
                  style={{ fontFamily: 'monospace', fontSize: 12 }}
                  value={testBody}
                  onChange={(e) => setTestBody(e.target.value)}
                  placeholder='{"key": "value"}'
                />
              )}
            </div>
            {testResult && (
              <div>
                <div style={{ display: 'flex', gap: 8, marginBottom: 8 }}>
                  <span className={`badge ${testResult.status.startsWith('2') ? 'badge-active' : 'badge-danger'}`}>{testResult.status}</span>
                  <span className="badge badge-muted">{testResult.ms} ms</span>
                </div>
                <pre style={{ background: '#0b0d12', color: '#e5e7eb', padding: 12, borderRadius: 10, fontSize: 11.5, maxHeight: 340, overflow: 'auto', margin: 0 }}>
                  {testResult.body}
                </pre>
              </div>
            )}
          </div>
        </div>
      )}

      {tab === 'errors' && (
        <div className="card">
          <div className="card-header">
            <div>
              <h3 className="card-title">Frontend Error & Crash Telemetry</h3>
              <p style={{ margin: '4px 0 0', fontSize: 12.5, color: 'var(--slate-500)' }}>
                Automatically receives uncaught JS exceptions, Promise rejections, and React ErrorBoundary crashes.
              </p>
            </div>
            <div style={{ display: 'flex', gap: 8 }}>
              <button className="btn btn-outline" onClick={() => simulateError.mutate()}>Log Test Error</button>
              <button className="btn btn-danger" onClick={() => clearResolved.mutate()}>Purge Resolved</button>
            </div>
          </div>
          <table className="table">
            <thead><tr><th>ID</th><th>Type</th><th>Message & Stack</th><th>Component</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {(errorsQ.data?.data ?? []).map((e) => (
                <tr key={e.id}>
                  <td>#{e.id}</td>
                  <td><code>{e.error_type}</code></td>
                  <td>
                    <strong>{e.message}</strong>
                    {e.stack_trace && <pre style={{ margin: '4px 0 0', fontSize: 11, color: 'var(--slate-500)', whiteSpace: 'pre-wrap' }}>{e.stack_trace.slice(0, 220)}</pre>}
                  </td>
                  <td>{e.component ?? 'window'}</td>
                  <td><span className={`badge ${e.status === 'resolved' ? 'badge-active' : 'badge-danger'}`}>{e.status}</span></td>
                  <td>
                    {e.status === 'open' && (
                      <button className="btn btn-teal" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => resolveError.mutate(e.id)}>Resolve</button>
                    )}
                  </td>
                </tr>
              ))}
              {(errorsQ.data?.data ?? []).length === 0 && (
                <tr><td colSpan={6} style={{ textAlign: 'center', color: 'var(--slate-500)', padding: 24 }}>Zero frontend errors captured. Click "Log Test Error" to test telemetry.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'database' && (
        <div className="grid-2">
          <div className="card">
            <div className="card-header">
              <div>
                <h3 className="card-title">Database Tables ({dbQ.data?.connection.driver})</h3>
                <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{dbQ.data?.connection.database}</div>
              </div>
              <input className="input" style={{ width: 170 }} placeholder="Filter tables..." value={tableSearch} onChange={(e) => setTableSearch(e.target.value)} />
            </div>
            <div style={{ maxHeight: 420, overflowY: 'auto' }}>
              <table className="table">
                <thead><tr><th>Table Name</th><th>Rows</th><th>Inspect</th></tr></thead>
                <tbody>
                  {filteredTables.map((t) => (
                    <tr key={t.name}>
                      <td><code>{t.name}</code></td>
                      <td><strong>{t.rows}</strong></td>
                      <td>
                        <button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => setSelectedTable(t.name)}>
                          Schema & Data
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
            <div className="card">
              <h3 className="card-title" style={{ marginBottom: 10 }}>Read-Only SQL Explorer</h3>
              <textarea
                className="input"
                rows={3}
                style={{ fontFamily: 'monospace', fontSize: 12, marginBottom: 8 }}
                value={sqlQuery}
                onChange={(e) => setSqlQuery(e.target.value)}
              />
              <button className="btn btn-teal" onClick={executeSql}>Run SELECT Query</button>
              {sqlError && <div className="alert alert-error" style={{ marginTop: 10 }}>{sqlError}</div>}
              {sqlResult && (
                <div style={{ marginTop: 10 }}>
                  <div style={{ fontSize: 12, color: 'var(--slate-500)', marginBottom: 6 }}>
                    {sqlResult.count} row(s) returned in {sqlResult.elapsed_ms} ms
                  </div>
                  <pre style={{ background: '#0b0d12', color: '#e5e7eb', padding: 10, borderRadius: 8, fontSize: 11, maxHeight: 200, overflow: 'auto', margin: 0 }}>
                    {JSON.stringify(sqlResult.rows, null, 2)}
                  </pre>
                </div>
              )}
            </div>

            {selectedTable && tableInspectQ.data && (
              <div className="card">
                <h3 className="card-title" style={{ marginBottom: 8 }}>Table: <code>{tableInspectQ.data.table}</code> ({tableInspectQ.data.total_rows} rows)</h3>
                <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginBottom: 10 }}>
                  {tableInspectQ.data.columns.map((c) => (
                    <span key={c.name} className="badge badge-muted">{c.name}: {c.type_name ?? c.type}</span>
                  ))}
                </div>
                <pre style={{ background: '#0b0d12', color: '#e5e7eb', padding: 10, borderRadius: 8, fontSize: 11, maxHeight: 180, overflow: 'auto', margin: 0 }}>
                  {JSON.stringify(tableInspectQ.data.sample_rows, null, 2)}
                </pre>
              </div>
            )}
          </div>
        </div>
      )}

      {tab === 'diagnostics' && (
        <div style={{ display: 'grid', gap: 16 }}>
          <div className="card">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
              <h3 className="card-title" style={{ margin: 0 }}>Automated DevOps Diagnostics & Security Scanner</h3>
              <span className={`badge ${(diagQ.data?.health_score ?? 100) >= 85 ? 'badge-active' : 'badge-warn'}`} style={{ fontSize: 13 }}>
                DevOps Health Score: {diagQ.data?.health_score ?? 100}/100
              </span>
            </div>
            <table className="table">
              <thead><tr><th>Diagnostic Check</th><th>Status</th><th>Detail</th></tr></thead>
              <tbody>
                {(diagQ.data?.checks ?? []).map((c) => (
                  <tr key={c.name}>
                    <td><strong>{c.name}</strong></td>
                    <td><span className={`badge ${c.status === 'pass' ? 'badge-active' : c.status === 'warn' ? 'badge-warn' : 'badge-danger'}`}>{c.status.toUpperCase()}</span></td>
                    <td><code>{c.detail}</code></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className="card">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
              <h3 className="card-title" style={{ margin: 0 }}>Transactional Outbox Event Stream & Replayer</h3>
              <button className="btn btn-teal" onClick={() => retryOutbox.mutate()} disabled={retryOutbox.isPending}>
                Retry Failed / Dead-Letter Events
              </button>
            </div>
            <table className="table">
              <thead><tr><th>ID</th><th>Tenant</th><th>Event Type</th><th>Status</th><th>Attempts</th><th>Last Error</th></tr></thead>
              <tbody>
                {(diagQ.data?.outbox_events ?? []).map((ev) => (
                  <tr key={ev.id}>
                    <td><code>#{ev.id}</code></td>
                    <td>#{ev.tenant_id}</td>
                    <td><code>{ev.type}</code></td>
                    <td><span className={`badge ${ev.status === 'published' ? 'badge-active' : ev.status === 'pending' ? 'badge-warn' : 'badge-danger'}`}>{ev.status}</span></td>
                    <td>{ev.attempts}</td>
                    <td style={{ fontSize: 12 }}>{ev.last_error ?? '—'}</td>
                  </tr>
                ))}
                {(diagQ.data?.outbox_events ?? []).length === 0 && <tr><td colSpan={6} style={{ color: 'var(--slate-500)' }}>No outbox events logged yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'snippets' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Saved Read-Only SQL Diagnostics Library</h3>
          <form onSubmit={(e) => { e.preventDefault(); saveSnippet.mutate(); }} style={{ display: 'grid', gap: 8, marginBottom: 14 }}>
            <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
              <input className="input" style={{ flex: 1 }} placeholder="Snippet Name (e.g. Active Tenants Audit)" value={snipName} onChange={(e) => setSnipName(e.target.value)} required />
              <input className="input" style={{ width: 150 }} placeholder="Category" value={snipCat} onChange={(e) => setSnipCat(e.target.value)} />
              <button className="btn btn-teal" type="submit">Save Snippet</button>
            </div>
            <textarea className="input" rows={2} style={{ fontFamily: 'monospace', fontSize: 12.5 }} value={snipSql} onChange={(e) => setSnipSql(e.target.value)} required />
          </form>
          <table className="table">
            <thead><tr><th>Name</th><th>Category</th><th>SELECT Query</th><th>Actions</th></tr></thead>
            <tbody>
              {(diagQ.data?.sql_snippets ?? []).map((s) => (
                <tr key={s.id}>
                  <td><strong>{s.name}</strong></td>
                  <td><span className="badge badge-muted">{s.category}</span></td>
                  <td><code style={{ fontSize: 11.5 }}>{s.sql_query}</code></td>
                  <td style={{ display: 'flex', gap: 6 }}>
                    <button className="btn btn-teal" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => { setSqlQuery(s.sql_query); setTab('database'); }}>Load in SQL</button>
                    <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delSnippet.mutate(s.id)}>✕</button>
                  </td>
                </tr>
              ))}
              {(diagQ.data?.sql_snippets ?? []).length === 0 && <tr><td colSpan={4} style={{ color: 'var(--slate-500)' }}>No saved SQL diagnostic snippets yet.</td></tr>}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'config' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>System, Database & Architecture Configuration</h3>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              saveSetting.mutate({ setting_key: cfgKey, category: cfgCat, setting_value: cfgVal, description: cfgDesc });
            }}
            className="grid-3"
            style={{ marginBottom: 16 }}
          >
            <input className="input" placeholder="Setting Key (e.g. db.pool_size)" value={cfgKey} onChange={(e) => setCfgKey(e.target.value)} required />
            <select className="select" value={cfgCat} onChange={(e) => setCfgCat(e.target.value)}>
              <option value="architecture">Architecture</option>
              <option value="database">Database</option>
              <option value="api">API</option>
              <option value="frontend">Frontend</option>
            </select>
            <input className="input" placeholder="Value" value={cfgVal} onChange={(e) => setCfgVal(e.target.value)} required />
            <input className="input" placeholder="Description" value={cfgDesc} onChange={(e) => setCfgDesc(e.target.value)} />
            <button className="btn btn-teal" type="submit">Save Setting</button>
          </form>
          <table className="table">
            <thead><tr><th>Key</th><th>Category</th><th>Value</th><th>Description</th><th>Edit</th></tr></thead>
            <tbody>
              {(settingsQ.data?.data ?? []).map((s) => (
                <tr key={s.id}>
                  <td><code>{s.setting_key}</code></td>
                  <td><span className="badge badge-muted">{s.category}</span></td>
                  <td><strong>{s.setting_value}</strong></td>
                  <td style={{ fontSize: 12, color: 'var(--slate-500)' }}>{s.description ?? '—'}</td>
                  <td>
                    <button
                      className="btn btn-outline"
                      style={{ padding: '3px 8px', fontSize: 11 }}
                      onClick={() => {
                        setCfgKey(s.setting_key);
                        setCfgCat(s.category);
                        setCfgVal(s.setting_value);
                        setCfgDesc(s.description ?? '');
                      }}
                    >
                      Edit
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
