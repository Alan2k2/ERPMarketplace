import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function AutomationApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [prompt, setPrompt] = useState('Give me a summary of revenue, deals, and employees');
  const [aiAnswer, setAiAnswer] = useState<{ answer: string; guardrail: string } | null>(null);
  const [whName, setWhName] = useState(''); const [whUrl, setWhUrl] = useState(''); const [whEvent, setWhEvent] = useState('accounting.journal.posted.v1');
  const [ruleName, setRuleName] = useState(''); const [ruleTrigger, setRuleTrigger] = useState('crm.deal.won.v1'); const [ruleAction, setRuleAction] = useState('Notify Finance & Post AR Journal');
  const [error, setError] = useState<string | null>(null);

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'automation'],
    queryFn: () => apiRequest<{
      webhooks: Array<{ id: number; name: string; target_url: string; event_type: string; signing_secret_preview: string }>;
      rules: Array<{ id: number; name: string; trigger_event: string; action_description: string }>;
    }>('/api/v1/automation/overview', { context: ctx }),
  });

  const askAi = useMutation({
    mutationFn: () => apiRequest<{ answer: string; guardrail: string }>('/api/v1/automation/ai/query', { method: 'POST', context: ctx, body: { prompt } }),
    onSuccess: (res) => { setError(null); setAiAnswer(res); },
    onError: (e: Error) => setError(e.message),
  });

  const addWh = useMutation({
    mutationFn: () => apiRequest('/api/v1/automation/webhooks', { method: 'POST', context: ctx, body: { name: whName, target_url: whUrl, event_type: whEvent } }),
    onSuccess: () => { setError(null); setWhName(''); setWhUrl(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'automation'] }); },
    onError: (e: Error) => setError(e.message),
  });

  const addRule = useMutation({
    mutationFn: () => apiRequest('/api/v1/automation/rules', { method: 'POST', context: ctx, body: { name: ruleName, trigger_event: ruleTrigger, action_description: ruleAction } }),
    onSuccess: () => { setRuleName(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'automation'] }); },
  });

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">AI ERP Assistant, Webhooks & Automation Hub</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Authorized natural-language tenant queries, SSRF-protected signed webhooks, and RPA rules.</p></div></div>
      {error && <div className="alert alert-error">{error}</div>}
      <div className="card">
        <h3 className="card-title" style={{ marginBottom: 10 }}>Authorized AI ERP Assistant</h3>
        <form onSubmit={(e) => { e.preventDefault(); askAi.mutate(); }} style={{ display: 'flex', gap: 10 }}>
          <input className="input" value={prompt} onChange={(e) => setPrompt(e.target.value)} required />
          <button className="btn btn-teal" type="submit" disabled={askAi.isPending}>Ask Assistant</button>
        </form>
        {aiAnswer && (
          <div className="alert alert-success" style={{ marginTop: 12, marginBottom: 0 }}>
            <div><strong>Answer:</strong> {aiAnswer.answer}</div>
            <div style={{ fontSize: 11, marginTop: 4, opacity: 0.85 }}>{aiAnswer.guardrail}</div>
          </div>
        )}
      </div>
      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Outbound Signed Webhooks</h3>
          <form onSubmit={(e) => { e.preventDefault(); addWh.mutate(); }} style={{ display: 'flex', flexDirection: 'column', gap: 8, marginBottom: 14 }}>
            <input className="input" placeholder="Webhook Name" value={whName} onChange={(e) => setWhName(e.target.value)} required />
            <input className="input" placeholder="https://hooks.partner.com/erp" value={whUrl} onChange={(e) => setWhUrl(e.target.value)} required />
            <input className="input" value={whEvent} onChange={(e) => setWhEvent(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Register Webhook</button>
          </form>
          <table className="table"><thead><tr><th>Name</th><th>Event</th><th>Secret</th></tr></thead><tbody>
            {(q.data?.webhooks ?? []).map((w) => <tr key={w.id}><td><strong>{w.name}</strong></td><td><code>{w.event_type}</code></td><td><code>{w.signing_secret_preview}</code></td></tr>)}
          </tbody></table>
        </div>
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Process Automation Rules</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRule.mutate(); }} style={{ display: 'flex', flexDirection: 'column', gap: 8, marginBottom: 14 }}>
            <input className="input" placeholder="Rule Name" value={ruleName} onChange={(e) => setRuleName(e.target.value)} required />
            <input className="input" value={ruleTrigger} onChange={(e) => setRuleTrigger(e.target.value)} required />
            <input className="input" value={ruleAction} onChange={(e) => setRuleAction(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Add Automation Rule</button>
          </form>
          <table className="table"><thead><tr><th>Rule</th><th>Trigger</th><th>Action</th></tr></thead><tbody>
            {(q.data?.rules ?? []).map((r) => <tr key={r.id}><td><strong>{r.name}</strong></td><td><code>{r.trigger_event}</code></td><td>{r.action_description}</td></tr>)}
          </tbody></table>
        </div>
      </div>
    </div>
  );
}
