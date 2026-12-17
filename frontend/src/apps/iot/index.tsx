import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function IotApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'devices' | 'telemetry' | 'rules'>('devices');
  const [devCode, setDevCode] = useState('');
  const [devName, setDevName] = useState('');
  const [sensorType, setSensorType] = useState('TEMPERATURE');
  const [selectedDev, setSelectedDev] = useState('');
  const [metric, setMetric] = useState('Temperature');
  const [val, setVal] = useState('24.5');
  const [unit, setUnit] = useState('°C');
  const [isAlert, setIsAlert] = useState(false);
  const [ruleName, setRuleName] = useState('');
  const [ruleType, setRuleType] = useState('TEMPERATURE');
  const [ruleOp, setRuleOp] = useState<'GT' | 'LT'>('GT');
  const [ruleThreshold, setRuleThreshold] = useState('8.0');

  const devicesQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'iot-devices'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; device_code: string; name: string; sensor_type: string; status: string }>;
        kpis: { total_devices: number; online: number; offline: number; active_alerts: number; active_rules: number };
      }>('/api/v1/iot/devices', { context: ctx }),
  });

  const readingsQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'iot-readings'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; device_code: string; device_name: string; metric_name: string; reading_value: string; unit: string; is_alert: boolean }>;
      }>('/api/v1/iot/readings', { context: ctx }),
  });

  const rulesQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'iot-rules'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; name: string; sensor_type: string; operator: string; threshold_value: string; is_active: boolean }>;
      }>('/api/v1/iot/rules', { context: ctx }),
  });

  const invAll = () => {
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'iot-devices'] });
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'iot-readings'] });
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'iot-rules'] });
  };

  const addDevice = useMutation({
    mutationFn: () => apiRequest('/api/v1/iot/devices', { method: 'POST', context: ctx, body: { device_code: devCode, name: devName, sensor_type: sensorType } }),
    onSuccess: () => { setDevCode(''); setDevName(''); invAll(); },
  });

  const toggleStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/iot/devices/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: invAll,
  });

  const addReading = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/iot/readings', {
        method: 'POST',
        context: ctx,
        body: { device_id: Number(selectedDev), metric_name: metric, reading_value: Number(val), unit, is_alert: isAlert },
      }),
    onSuccess: invAll,
  });

  const resolveAlert = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/iot/readings/${id}/resolve`, { method: 'POST', context: ctx }),
    onSuccess: invAll,
  });

  const addRule = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/iot/rules', {
        method: 'POST',
        context: ctx,
        body: { name: ruleName, sensor_type: ruleType, operator: ruleOp, threshold_value: Number(ruleThreshold) },
      }),
    onSuccess: () => { setRuleName(''); invAll(); },
  });

  const toggleRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/iot/rules/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: invAll,
  });

  const devices = devicesQ.data?.data ?? [];
  const readings = readingsQ.data?.data ?? [];
  const rules = rulesQ.data?.data ?? [];
  const kpis = devicesQ.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Industrial IoT Fleet, Live Telemetry & Automated Alert Rules</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Connected sensor fleet, real-time telemetry ingestion, and automatic threshold breach detection.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => exportToCsv(`iot-${tab}.csv`, tab === 'devices' ? devices : tab === 'telemetry' ? readings : rules)}>
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Registered Devices</div><div className="kpi-value">{kpis?.total_devices ?? 0} ({kpis?.online ?? 0} Online)</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Active Threshold Alerts</div><div className="kpi-value">{kpis?.active_alerts ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Active Auto-Alert Rules</div><div className="kpi-value">{kpis?.active_rules ?? 0}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
        <button className={`btn ${tab === 'devices' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('devices')}>Devices ({devices.length})</button>
        <button className={`btn ${tab === 'telemetry' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('telemetry')}>Telemetry Stream ({readings.length})</button>
        <button className={`btn ${tab === 'rules' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('rules')}>Automated Alert Rules ({rules.length})</button>
      </div>

      {tab === 'devices' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Connected IoT Devices</h3>
          <form onSubmit={(e) => { e.preventDefault(); addDevice.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Code (e.g. SNS-001)" value={devCode} onChange={(e) => setDevCode(e.target.value)} required />
            <input className="input" placeholder="Device Name" value={devName} onChange={(e) => setDevName(e.target.value)} required />
            <select className="select" value={sensorType} onChange={(e) => setSensorType(e.target.value)}>
              <option value="TEMPERATURE">Temperature</option><option value="VIBRATION">Vibration</option><option value="POWER">Power / kWh</option><option value="HUMIDITY">Humidity</option>
            </select>
            <button className="btn btn-teal" type="submit">Register Sensor</button>
          </form>
          <table className="table">
            <thead><tr><th>Code</th><th>Device</th><th>Type</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {devices.map((d) => (
                <tr key={d.id}>
                  <td><code>{d.device_code}</code></td>
                  <td><strong>{d.name}</strong></td>
                  <td>{d.sensor_type}</td>
                  <td><span className={`badge ${d.status === 'ONLINE' ? 'badge-active' : 'badge-warn'}`}>{d.status}</span></td>
                  <td>
                    <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => toggleStatus.mutate({ id: d.id, status: d.status === 'ONLINE' ? 'MAINTENANCE' : 'ONLINE' })}>
                      {d.status === 'ONLINE' ? 'Maintenance' : 'Bring Online'}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'telemetry' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Telemetry Ingestion & Alert Resolution</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (selectedDev) addReading.mutate(); }} style={{ display: 'grid', gap: 8, marginBottom: 14 }}>
            <div className="grid-2">
              <select className="select" value={selectedDev} onChange={(e) => setSelectedDev(e.target.value)} required>
                <option value="">Select Device...</option>
                {devices.map((d) => <option key={d.id} value={d.id}>{d.device_code} — {d.name} ({d.sensor_type})</option>)}
              </select>
              <input className="input" placeholder="Metric (e.g. Core Temp)" value={metric} onChange={(e) => setMetric(e.target.value)} required />
            </div>
            <div className="grid-3">
              <input className="input" type="number" step="0.01" value={val} onChange={(e) => setVal(e.target.value)} required />
              <input className="input" placeholder="Unit" value={unit} onChange={(e) => setUnit(e.target.value)} />
              <label style={{ display: 'flex', alignItems: 'center', gap: 6, fontSize: 12.5 }}>
                <input type="checkbox" checked={isAlert} onChange={(e) => setIsAlert(e.target.checked)} /> Force Alert (or auto-evaluated by Rules)
              </label>
            </div>
            <button className="btn btn-primary" type="submit" disabled={!selectedDev}>Ingest Reading</button>
          </form>
          <table className="table">
            <thead><tr><th>Device</th><th>Metric</th><th>Value</th><th>State</th><th>Action</th></tr></thead>
            <tbody>
              {readings.map((r) => (
                <tr key={r.id}>
                  <td><code>{r.device_code}</code> — {r.device_name}</td>
                  <td>{r.metric_name}</td>
                  <td><strong>{Number(r.reading_value).toFixed(2)} {r.unit}</strong></td>
                  <td><span className={`badge ${r.is_alert ? 'badge-danger' : 'badge-active'}`}>{r.is_alert ? 'ALERT' : 'NORMAL'}</span></td>
                  <td>
                    {r.is_alert && (
                      <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => resolveAlert.mutate(r.id)}>Resolve Alert</button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'rules' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Automated Alert Threshold Rules</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRule.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Rule Name (e.g. Overheat Alarm)" value={ruleName} onChange={(e) => setRuleName(e.target.value)} required />
            <select className="select" value={ruleType} onChange={(e) => setRuleType(e.target.value)}>
              <option value="TEMPERATURE">Temperature</option><option value="VIBRATION">Vibration</option><option value="POWER">Power / kWh</option><option value="HUMIDITY">Humidity</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={ruleOp} onChange={(e) => setRuleOp(e.target.value as 'GT' | 'LT')}>
                <option value="GT">&gt; Greater Than</option><option value="LT">&lt; Less Than</option>
              </select>
              <input className="input" type="number" step="0.01" value={ruleThreshold} onChange={(e) => setRuleThreshold(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit">Add Alert Rule</button>
          </form>
          <table className="table">
            <thead><tr><th>Rule Name</th><th>Sensor Type</th><th>Condition</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {rules.map((r) => (
                <tr key={r.id}>
                  <td><strong>{r.name}</strong></td>
                  <td><code>{r.sensor_type}</code></td>
                  <td><code>{r.operator === 'GT' ? '>' : '<'} {Number(r.threshold_value).toFixed(2)}</code></td>
                  <td><span className={`badge ${r.is_active ? 'badge-active' : 'badge-muted'}`}>{r.is_active ? 'ACTIVE' : 'PAUSED'}</span></td>
                  <td>
                    <button className="btn btn-outline" style={{ padding: '4px 8px', fontSize: 11.5 }} onClick={() => toggleRule.mutate(r.id)}>
                      {r.is_active ? 'Pause' : 'Enable'}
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
