import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Activity, AlertTriangle, CheckSquare, Clock, DollarSign, Download, FileText, History, ListChecks, Maximize2, MessageSquare, Minimize2, Pin, Play, Printer, RefreshCw, ShieldCheck, Sliders, Sparkles, Star, StickyNote, Target, ThumbsUp, Webhook, Workflow, Zap } from 'lucide-react';
import { apiRequest } from '../lib/api';

interface PackageToolkitProps {
  appSlug: string;
  tenantId: number;
  companyId: number;
  isPinned?: boolean;
  onTogglePin?: (slug: string) => void;
}

export function PackageToolkit({ appSlug, tenantId, companyId, isPinned = false, onTogglePin }: PackageToolkitProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [panel, setPanel] = useState<'none' | 'ai' | 'tasks' | 'approvals' | 'goals' | 'budgets' | 'slas' | 'rules' | 'feed' | 'checklists' | 'docs' | 'webhooks' | 'fields' | 'jobs' | 'notes' | 'audit'>('none');
  const [compact, setCompact] = useState(() => document.body.classList.contains('density-compact'));
  const [taskTitle, setTaskTitle] = useState('');
  const [taskPrio, setTaskPrio] = useState<'low' | 'medium' | 'high'>('medium');
  const [taskAssignee, setTaskAssignee] = useState('');
  const [noteBody, setNoteBody] = useState('');
  const [appTitle, setAppTitle] = useState('');
  const [appAmt, setAppAmt] = useState('0');
  const [goalMetric, setGoalMetric] = useState('');
  const [goalTarget, setGoalTarget] = useState('100');
  const [goalUnit, setGoalUnit] = useState('%');
  const [cfName, setCfName] = useState('');
  const [cfType, setCfType] = useState<'text' | 'number' | 'date' | 'boolean'>('text');
  const [cfVal, setCfVal] = useState('');
  const [jobName, setJobName] = useState('');
  const [jobFreq, setJobFreq] = useState<'daily' | 'weekly' | 'monthly'>('daily');
  const [jobAction, setJobAction] = useState('');
  const [bCenter, setBCenter] = useState('');
  const [bPeriod, setBPeriod] = useState('FY2026-Q1');
  const [bAlloc, setBAlloc] = useState('10000');
  const [slaTitle, setSlaTitle] = useState('');
  const [slaSev, setSlaSev] = useState<'low' | 'medium' | 'high' | 'critical'>('high');
  const [slaHours, setSlaHours] = useState('24');
  const [docTitle, setDocTitle] = useState('');
  const [docType, setDocType] = useState<'sop' | 'policy' | 'contract' | 'certificate' | 'report'>('sop');
  const [docUrl, setDocUrl] = useState('');
  const [whName, setWhName] = useState('');
  const [whEvent, setWhEvent] = useState('');
  const [whUrl, setWhUrl] = useState('');
  const [ruleName, setRuleName] = useState('');
  const [ruleTrigger, setRuleTrigger] = useState('');
  const [ruleCond, setRuleCond] = useState('amount > 5000');
  const [ruleAction, setRuleAction] = useState<'notify_bell' | 'create_task' | 'fire_webhook' | 'flag_audit'>('notify_bell');
  const [cmtMsg, setCmtMsg] = useState('');
  const [cmtTag, setCmtTag] = useState<'update' | 'decision' | 'blocker' | 'handoff'>('update');
  const [clTitle, setClTitle] = useState('');
  const [clCat, setClCat] = useState<'onboarding' | 'month_end' | 'audit' | 'release' | 'daily_ops'>('daily_ops');
  const [clItemsText, setClItemsText] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'toolkit', appSlug],
    queryFn: () =>
      apiRequest<{
        tasks: Array<{ id: number; title: string; priority: string; assigned_to: string | null; status: string }>;
        notes: Array<{ id: number; author: string; body: string; created_at: string }>;
        approvals: Array<{ id: number; title: string; requested_by: string; amount: string; status: string; decided_by: string | null }>;
        goals: Array<{ id: number; metric_name: string; target_value: string; current_value: string; unit: string }>;
        custom_fields: Array<{ id: number; field_name: string; field_type: string; field_value: string | null; is_required: boolean }>;
        schedules: Array<{ id: number; job_name: string; frequency: string; action_summary: string; is_active: boolean; run_count: number; last_run_at: string | null }>;
        budgets: Array<{ id: number; cost_center: string; fiscal_period: string; allocated_amount: string; spent_amount: string; status: string }>;
        slas: Array<{ id: number; title: string; severity: string; target_hours: number; owner: string | null; status: string }>;
        documents: Array<{ id: number; title: string; doc_type: string; version: string; reference_url: string | null; owner: string | null; status: string }>;
        webhooks: Array<{ id: number; name: string; event_trigger: string; target_url: string; is_active: boolean; delivery_count: number; last_fired_at: string | null }>;
        rules: Array<{ id: number; rule_name: string; trigger_event: string; condition_expr: string | null; action_type: string; is_active: boolean; trigger_count: number; last_triggered_at: string | null }>;
        comments: Array<{ id: number; author: string; tag: string; message: string; is_pinned: boolean; likes_count: number; created_at: string }>;
        checklists: Array<{ id: number; title: string; category: string; completion_pct: number; items: Array<{ label: string; done: boolean }> }>;
        recent_audit: Array<{ id: number; action: string; outcome: string; resource_type: string | null; resource_id: string | null; occurred_at: string }>;
        open_tasks_count: number;
        pending_approvals_count: number;
        over_budget_count: number;
        open_slas_count: number;
        health_score: number;
        ai_brief?: { grade: string; summary: string; insights: Array<{ severity: string; text: string; suggested_task: string | null }> };
      }>(`/api/v1/workspace/toolkit/${appSlug}`, { context: ctx }),
  });

  const inv = () => {
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'toolkit', appSlug] });
    qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'notifications'] });
  };

  const addTask = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/tasks`, {
        method: 'POST', context: ctx,
        body: { title: taskTitle, priority: taskPrio, assigned_to: taskAssignee || null },
      }),
    onSuccess: () => { setTaskTitle(''); setTaskAssignee(''); inv(); },
  });

  const toggleTask = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/tasks/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const delTask = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/tasks/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addNote = useMutation({
    mutationFn: () => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/notes`, { method: 'POST', context: ctx, body: { body: noteBody } }),
    onSuccess: () => { setNoteBody(''); inv(); },
  });

  const delNote = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/notes/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addApproval = useMutation({
    mutationFn: () => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/approvals`, { method: 'POST', context: ctx, body: { title: appTitle, amount: Number(appAmt) } }),
    onSuccess: () => { setAppTitle(''); setAppAmt('0'); inv(); },
  });

  const decideApproval = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'approved' | 'rejected' }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/approvals/${id}/decide`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addGoal = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/goals`, {
        method: 'POST', context: ctx,
        body: { metric_name: goalMetric, target_value: Number(goalTarget), unit: goalUnit },
      }),
    onSuccess: () => { setGoalMetric(''); inv(); },
  });

  const bumpGoal = useMutation({
    mutationFn: ({ id, current_value }: { id: number; current_value: number }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/goals/${id}/progress`, { method: 'POST', context: ctx, body: { current_value } }),
    onSuccess: inv,
  });

  const delGoal = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/goals/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addCf = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/custom-fields`, {
        method: 'POST', context: ctx,
        body: { field_name: cfName, field_type: cfType, field_value: cfVal },
      }),
    onSuccess: () => { setCfName(''); setCfVal(''); inv(); },
  });

  const delCf = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/custom-fields/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addJob = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/schedules`, {
        method: 'POST', context: ctx,
        body: { job_name: jobName, frequency: jobFreq, action_summary: jobAction },
      }),
    onSuccess: () => { setJobName(''); setJobAction(''); inv(); },
  });

  const runJob = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/schedules/${id}/run`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const toggleJob = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/schedules/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const delJob = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/schedules/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addBudget = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/budgets`, {
        method: 'POST', context: ctx,
        body: { cost_center: bCenter, fiscal_period: bPeriod, allocated_amount: Number(bAlloc) },
      }),
    onSuccess: () => { setBCenter(''); inv(); },
  });

  const spendBudget = useMutation({
    mutationFn: ({ id, add_spend }: { id: number; add_spend: number }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/budgets/${id}/spend`, { method: 'POST', context: ctx, body: { add_spend } }),
    onSuccess: inv,
  });

  const delBudget = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/budgets/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addSla = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/slas`, {
        method: 'POST', context: ctx,
        body: { title: slaTitle, severity: slaSev, target_hours: Number(slaHours) },
      }),
    onSuccess: () => { setSlaTitle(''); inv(); },
  });

  const setSlaStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'investigating' | 'escalated' | 'resolved' }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/slas/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const delSla = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/slas/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addDoc = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/documents`, {
        method: 'POST', context: ctx,
        body: { title: docTitle, doc_type: docType, reference_url: docUrl || null },
      }),
    onSuccess: () => { setDocTitle(''); setDocUrl(''); inv(); },
  });

  const bumpDoc = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/documents/${id}/bump`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const delDoc = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/documents/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addWebhook = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/webhooks`, {
        method: 'POST', context: ctx,
        body: { name: whName, event_trigger: whEvent || `${appSlug}.record.updated`, target_url: whUrl },
      }),
    onSuccess: () => { setWhName(''); setWhEvent(''); setWhUrl(''); inv(); },
  });

  const testWebhook = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/webhooks/${id}/test`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const toggleWebhook = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/webhooks/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const delWebhook = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/webhooks/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addQuickTask = useMutation({
    mutationFn: (title: string) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/tasks`, { method: 'POST', context: ctx, body: { title, priority: 'high' } }),
    onSuccess: inv,
  });

  const addRule = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/rules`, {
        method: 'POST', context: ctx,
        body: { rule_name: ruleName, trigger_event: ruleTrigger || `${appSlug}.record.created`, condition_expr: ruleCond, action_type: ruleAction },
      }),
    onSuccess: () => { setRuleName(''); setRuleTrigger(''); inv(); },
  });

  const simRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/rules/${id}/simulate`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const toggleRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/rules/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const delRule = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/rules/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addComment = useMutation({
    mutationFn: () =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/comments`, { method: 'POST', context: ctx, body: { message: cmtMsg, tag: cmtTag } }),
    onSuccess: () => { setCmtMsg(''); inv(); },
  });

  const reactComment = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'pin' | 'like' }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/comments/${id}/interact`, { method: 'POST', context: ctx, body: { action } }),
    onSuccess: inv,
  });

  const delComment = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/comments/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  const addChecklist = useMutation({
    mutationFn: (payload?: { title: string; category: string; items: string[] }) => {
      const items = payload
        ? payload.items
        : clItemsText.split(',').map((s) => s.trim()).filter(Boolean);
      return apiRequest(`/api/v1/workspace/toolkit/${appSlug}/checklists`, {
        method: 'POST', context: ctx,
        body: {
          title: payload ? payload.title : clTitle,
          category: payload ? payload.category : clCat,
          items: items.length > 0 ? items : ['Verify records', 'Manager sign-off'],
        },
      });
    },
    onSuccess: () => { setClTitle(''); setClItemsText(''); inv(); },
  });

  const toggleClItem = useMutation({
    mutationFn: ({ id, index }: { id: number; index: number }) =>
      apiRequest(`/api/v1/workspace/toolkit/${appSlug}/checklists/${id}/toggle-item`, { method: 'POST', context: ctx, body: { index } }),
    onSuccess: inv,
  });

  const delChecklist = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/toolkit/${appSlug}/checklists/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: inv,
  });

  function exportCsvReport() {
    if (!q.data) return;
    const rows: string[][] = [
      ['Section', 'Title / Name', 'Status / Metric', 'Detail'],
      ['Health', `${appSlug} Health Score`, `${q.data.health_score ?? 100}/100`, `Open Tasks: ${q.data.open_tasks_count}, Open SLAs: ${q.data.open_slas_count ?? 0}`],
      ...(q.data.tasks ?? []).map((t) => ['Task', t.title, t.status, `Priority: ${t.priority}`]),
      ...(q.data.approvals ?? []).map((a) => ['Approval', a.title, a.status, `Amount: $${a.amount}`]),
      ...(q.data.budgets ?? []).map((b) => ['Budget', b.cost_center, b.status, `Spent $${b.spent_amount} / $${b.allocated_amount}`]),
      ...(q.data.slas ?? []).map((s) => ['SLA', s.title, s.status, `Severity: ${s.severity} (${s.target_hours}h)`]),
      ...(q.data.documents ?? []).map((d) => ['Document', d.title, `v${d.version}`, d.doc_type]),
    ];
    const blob = new Blob([rows.map((r) => r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(',')).join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `boltoni-${appSlug}-report.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  function toggleDensity() {
    const next = !compact;
    setCompact(next);
    document.body.classList.toggle('density-compact', next);
  }

  function exportJson() {
    if (!q.data) return;
    const blob = new Blob([JSON.stringify({ app_slug: appSlug, exported_at: new Date().toISOString(), ...q.data }, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `boltoni-${appSlug}-snapshot.json`;
    a.click();
    URL.revokeObjectURL(url);
  }

  const openTasks = q.data?.open_tasks_count ?? 0;
  const pendingApprovals = q.data?.pending_approvals_count ?? 0;
  const goalsCount = (q.data?.goals ?? []).length;
  const budgetsCount = (q.data?.budgets ?? []).length;
  const openSlas = q.data?.open_slas_count ?? 0;
  const docsCount = (q.data?.documents ?? []).length;
  const webhooksCount = (q.data?.webhooks ?? []).length;
  const rulesCount = (q.data?.rules ?? []).length;
  const feedCount = (q.data?.comments ?? []).length;
  const checklistsCount = (q.data?.checklists ?? []).length;
  const fieldsCount = (q.data?.custom_fields ?? []).length;
  const jobsCount = (q.data?.schedules ?? []).length;
  const notesCount = (q.data?.notes ?? []).length;
  const auditCount = (q.data?.recent_audit ?? []).length;
  const healthScore = q.data?.health_score ?? 100;

  return (
    <div style={{ marginBottom: 16 }}>
      <div className="pkg-toolkit-bar">
        <div style={{ display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
          <span className="badge badge-brand" style={{ textTransform: 'uppercase', letterSpacing: '0.06em' }}>{appSlug}</span>
          <span
            className={`badge ${healthScore >= 85 ? 'badge-active' : healthScore >= 60 ? 'badge-warn' : 'badge-danger'}`}
            style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}
            title="Live Package Health Score (derived from tasks, approvals, budgets & SLA escalations)"
          >
            <Activity size={11} /> Health {healthScore}%
          </span>
          {onTogglePin && (
            <button
              className={`btn ${isPinned ? 'btn-teal' : 'btn-outline'}`}
              style={{ padding: '4px 9px', fontSize: 12 }}
              title={isPinned ? 'Unpin from Sidebar Favorites' : 'Pin to Sidebar Favorites'}
              onClick={() => onTogglePin(appSlug)}
            >
              <Star size={13} fill={isPinned ? '#ffffff' : 'none'} /> {isPinned ? 'Pinned' : 'Pin'}
            </button>
          )}
          <button className={`btn ${panel === 'ai' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'ai' ? 'none' : 'ai')}>
            <Sparkles size={13} /> AI Brief {q.data?.ai_brief?.grade ? `(${q.data.ai_brief.grade})` : ''}
          </button>
          <button className={`btn ${panel === 'tasks' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'tasks' ? 'none' : 'tasks')}>
            <CheckSquare size={13} /> Tasks {openTasks > 0 ? `(${openTasks})` : ''}
          </button>
          <button className={`btn ${panel === 'approvals' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'approvals' ? 'none' : 'approvals')}>
            <ShieldCheck size={13} /> Approvals {pendingApprovals > 0 ? `(${pendingApprovals})` : ''}
          </button>
          <button className={`btn ${panel === 'goals' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'goals' ? 'none' : 'goals')}>
            <Target size={13} /> KPIs {goalsCount > 0 ? `(${goalsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'budgets' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'budgets' ? 'none' : 'budgets')}>
            <DollarSign size={13} /> Budgets {budgetsCount > 0 ? `(${budgetsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'slas' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'slas' ? 'none' : 'slas')}>
            <AlertTriangle size={13} /> SLAs {openSlas > 0 ? `(${openSlas})` : ''}
          </button>
          <button className={`btn ${panel === 'rules' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'rules' ? 'none' : 'rules')}>
            <Workflow size={13} /> Rules {rulesCount > 0 ? `(${rulesCount})` : ''}
          </button>
          <button className={`btn ${panel === 'checklists' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'checklists' ? 'none' : 'checklists')}>
            <ListChecks size={13} /> Checklists {checklistsCount > 0 ? `(${checklistsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'feed' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'feed' ? 'none' : 'feed')}>
            <MessageSquare size={13} /> Team Feed {feedCount > 0 ? `(${feedCount})` : ''}
          </button>
          <button className={`btn ${panel === 'docs' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'docs' ? 'none' : 'docs')}>
            <FileText size={13} /> Docs {docsCount > 0 ? `(${docsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'webhooks' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'webhooks' ? 'none' : 'webhooks')}>
            <Webhook size={13} /> Webhooks {webhooksCount > 0 ? `(${webhooksCount})` : ''}
          </button>
          <button className={`btn ${panel === 'fields' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'fields' ? 'none' : 'fields')}>
            <Sliders size={13} /> Fields {fieldsCount > 0 ? `(${fieldsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'jobs' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'jobs' ? 'none' : 'jobs')}>
            <Clock size={13} /> Jobs {jobsCount > 0 ? `(${jobsCount})` : ''}
          </button>
          <button className={`btn ${panel === 'notes' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'notes' ? 'none' : 'notes')}>
            <StickyNote size={13} /> Notes {notesCount > 0 ? `(${notesCount})` : ''}
          </button>
          <button className={`btn ${panel === 'audit' ? 'btn-teal' : 'btn-outline'}`} style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setPanel(panel === 'audit' ? 'none' : 'audit')}>
            <History size={13} /> Audit {auditCount > 0 ? `(${auditCount})` : ''}
          </button>
        </div>
        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 12 }} onClick={toggleDensity} title="Toggle Table Density">
            {compact ? <Maximize2 size={13} /> : <Minimize2 size={13} />} {compact ? 'Cozy' : 'Compact'}
          </button>
          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 12 }} onClick={exportCsvReport} title="Export Package Operational CSV Report">
            <Download size={13} /> CSV
          </button>
          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 12 }} onClick={exportJson} title="Export Package JSON Snapshot">
            <Download size={13} /> JSON
          </button>
          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 12 }} onClick={() => qc.invalidateQueries({ queryKey: ['tenant', tenantId] })}>
            <RefreshCw size={13} /> Refresh
          </button>
          <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 12 }} onClick={() => window.print()}>
            <Printer size={13} /> PDF
          </button>
        </div>
      </div>

      {panel === 'ai' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0, borderLeft: '4px solid var(--brand-red)' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10, flexWrap: 'wrap', gap: 8 }}>
            <div>
              <strong style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 14 }}>
                <Sparkles size={15} /> Boltoni AI Executive Brief — {appSlug.toUpperCase()}
              </strong>
              <div style={{ fontSize: 12.5, color: 'var(--slate-600)', marginTop: 2 }}>{q.data?.ai_brief?.summary}</div>
            </div>
            <span className="badge badge-brand" style={{ fontSize: 13 }}>Grade: {q.data?.ai_brief?.grade ?? 'A+'}</span>
          </div>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.ai_brief?.insights ?? []).map((ins, i) => (
              <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 10, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)', flexWrap: 'wrap' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <span className={`badge ${ins.severity === 'critical' ? 'badge-danger' : ins.severity === 'warning' ? 'badge-warn' : ins.severity === 'success' ? 'badge-active' : 'badge-muted'}`}>
                    {ins.severity}
                  </span>
                  <span style={{ fontSize: 13 }}>{ins.text}</span>
                </div>
                {ins.suggested_task && (
                  <button className="btn btn-teal" style={{ padding: '3px 9px', fontSize: 11.5 }} onClick={() => addQuickTask.mutate(ins.suggested_task!)}>
                    + Auto-Create Task
                  </button>
                )}
              </div>
            ))}
          </div>
        </div>
      )}

      {panel === 'rules' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addRule.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Rule Name (e.g. High-Value Alert)" value={ruleName} onChange={(e) => setRuleName(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder={`Trigger (${appSlug}.record.created)`} value={ruleTrigger} onChange={(e) => setRuleTrigger(e.target.value)} />
              <input className="input" placeholder="IF condition" value={ruleCond} onChange={(e) => setRuleCond(e.target.value)} />
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={ruleAction} onChange={(e) => setRuleAction(e.target.value as 'notify_bell' | 'create_task' | 'fire_webhook' | 'flag_audit')}>
                <option value="notify_bell">THEN: Notify Bell</option>
                <option value="create_task">THEN: Create Task</option>
                <option value="fire_webhook">THEN: Fire Webhook</option>
                <option value="flag_audit">THEN: Flag Audit</option>
              </select>
              <button className="btn btn-teal" type="submit">Add Rule</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.rules ?? []).map((r) => (
              <div key={r.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)', flexWrap: 'wrap' }}>
                <div>
                  <strong>{r.rule_name}</strong> <span className={`badge ${r.is_active ? 'badge-active' : 'badge-warn'}`}>{r.is_active ? 'active' : 'paused'}</span>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)', marginTop: 2 }}>
                    WHEN <code>{r.trigger_event}</code> IF <code>{r.condition_expr || 'always'}</code> → THEN <strong>{r.action_type}</strong> • Fired: <strong>{r.trigger_count}x</strong>
                  </div>
                </div>
                <div style={{ display: 'flex', gap: 6 }}>
                  <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => simRule.mutate(r.id)}><Play size={11} /> Simulate</button>
                  <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => toggleRule.mutate(r.id)}>{r.is_active ? 'Pause' : 'Resume'}</button>
                  <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => delRule.mutate(r.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.rules ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No IF/THEN automation rules defined for {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'checklists' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginBottom: 10 }}>
            <button
              className="btn btn-outline"
              style={{ padding: '4px 10px', fontSize: 11.5 }}
              onClick={() => addChecklist.mutate({
                title: `${appSlug.toUpperCase()} Month-End Sign-Off`,
                category: 'month_end',
                items: ['Reconcile ledger & balances', 'Clear pending approvals', 'Verify SLA compliance', 'Export PDF/CSV archive'],
              })}
            >
              + 1-Click Month-End Runbook
            </button>
            <button
              className="btn btn-outline"
              style={{ padding: '4px 10px', fontSize: 11.5 }}
              onClick={() => addChecklist.mutate({
                title: `${appSlug.toUpperCase()} ISO Audit Readiness`,
                category: 'audit',
                items: ['Confirm SOP versions up-to-date', 'Review security audit trail', 'Validate role permissions', 'Sign compliance certificate'],
              })}
            >
              + 1-Click Audit Readiness
            </button>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); addChecklist.mutate(undefined); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Checklist / Runbook title" value={clTitle} onChange={(e) => setClTitle(e.target.value)} required />
            <select className="select" value={clCat} onChange={(e) => setClCat(e.target.value as 'onboarding' | 'month_end' | 'audit' | 'release' | 'daily_ops')}>
              <option value="daily_ops">Daily Ops</option><option value="month_end">Month-End</option><option value="audit">Audit</option><option value="release">Release</option><option value="onboarding">Onboarding</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Steps (comma-separated)" value={clItemsText} onChange={(e) => setClItemsText(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Create</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 10 }}>
            {(q.data?.checklists ?? []).map((cl) => (
              <div key={cl.id} style={{ padding: '10px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
                  <div>
                    <strong>{cl.title}</strong> <span className="badge badge-muted">{cl.category}</span>{' '}
                    <span className={`badge ${cl.completion_pct === 100 ? 'badge-active' : 'badge-warn'}`}>{cl.completion_pct}% complete</span>
                  </div>
                  <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delChecklist.mutate(cl.id)}>✕</button>
                </div>
                <div style={{ height: 6, borderRadius: 999, background: 'var(--slate-200)', overflow: 'hidden', marginBottom: 8 }}>
                  <div style={{ height: '100%', width: `${cl.completion_pct}%`, background: cl.completion_pct === 100 ? '#10b981' : '#e00000', borderRadius: 999 }} />
                </div>
                <div style={{ display: 'grid', gap: 4 }}>
                  {(cl.items ?? []).map((it, idx) => (
                    <label key={idx} style={{ display: 'flex', alignItems: 'center', gap: 8, fontSize: 12.5, cursor: 'pointer', textDecoration: it.done ? 'line-through' : 'none', opacity: it.done ? 0.6 : 1 }}>
                      <input type="checkbox" checked={it.done} onChange={() => toggleClItem.mutate({ id: cl.id, index: idx })} />
                      <span>{it.label}</span>
                    </label>
                  ))}
                </div>
              </div>
            ))}
            {(q.data?.checklists ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No SOP checklists yet — use a 1-click template above or create your own.</div>}
          </div>
        </div>
      )}

      {panel === 'feed' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addComment.mutate(); }} style={{ display: 'flex', gap: 8, marginBottom: 12, flexWrap: 'wrap' }}>
            <select className="select" style={{ width: 130 }} value={cmtTag} onChange={(e) => setCmtTag(e.target.value as 'update' | 'decision' | 'blocker' | 'handoff')}>
              <option value="update">Update</option><option value="decision">Decision</option><option value="blocker">Blocker</option><option value="handoff">Handoff</option>
            </select>
            <input className="input" style={{ flex: 1, minWidth: 200 }} placeholder={`Post an @mention update or handoff in ${appSlug}...`} value={cmtMsg} onChange={(e) => setCmtMsg(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Post</button>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.comments ?? []).map((c) => (
              <div key={c.id} style={{ padding: '8px 12px', borderRadius: 8, border: c.is_pinned ? '1px solid var(--brand-red)' : '1px solid var(--slate-200)', display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 10 }}>
                <div>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)', marginBottom: 3, display: 'flex', alignItems: 'center', gap: 6 }}>
                    <strong>{c.author}</strong>
                    <span className={`badge ${c.tag === 'blocker' ? 'badge-danger' : c.tag === 'decision' ? 'badge-active' : 'badge-muted'}`}>{c.tag}</span>
                    {c.is_pinned && <span className="badge badge-brand">Pinned</span>}
                    <span>• {new Date(c.created_at).toLocaleString()}</span>
                  </div>
                  <div style={{ fontSize: 13 }}>{c.message}</div>
                </div>
                <div style={{ display: 'flex', gap: 4 }}>
                  <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => reactComment.mutate({ id: c.id, action: 'like' })}><ThumbsUp size={11} /> {c.likes_count}</button>
                  <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => reactComment.mutate({ id: c.id, action: 'pin' })} title="Pin / Unpin"><Pin size={11} /></button>
                  <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delComment.mutate(c.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.comments ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No team discussion posts in {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'tasks' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addTask.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder={`Add action item for ${appSlug}...`} value={taskTitle} onChange={(e) => setTaskTitle(e.target.value)} required />
            <input className="input" placeholder="Assignee (optional)" value={taskAssignee} onChange={(e) => setTaskAssignee(e.target.value)} />
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={taskPrio} onChange={(e) => setTaskPrio(e.target.value as 'low' | 'medium' | 'high')}>
                <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option>
              </select>
              <button className="btn btn-teal" type="submit">Add</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 6 }}>
            {(q.data?.tasks ?? []).map((t) => (
              <div key={t.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '7px 10px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <label style={{ display: 'flex', alignItems: 'center', gap: 8, cursor: 'pointer', textDecoration: t.status === 'done' ? 'line-through' : 'none', opacity: t.status === 'done' ? 0.6 : 1 }}>
                  <input type="checkbox" checked={t.status === 'done'} onChange={() => toggleTask.mutate(t.id)} />
                  <strong>{t.title}</strong>
                  {t.assigned_to && <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>• {t.assigned_to}</span>}
                </label>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <span className={`badge ${t.priority === 'high' ? 'badge-danger' : t.priority === 'medium' ? 'badge-warn' : 'badge-muted'}`}>{t.priority}</span>
                  <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delTask.mutate(t.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.tasks ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No action items logged for this package yet.</div>}
          </div>
        </div>
      )}

      {panel === 'approvals' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addApproval.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder={`Approval request in ${appSlug}...`} value={appTitle} onChange={(e) => setAppTitle(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Amount ($ optional)" value={appAmt} onChange={(e) => setAppAmt(e.target.value)} />
            <button className="btn btn-teal" type="submit">Request Approval</button>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.approvals ?? []).map((a) => (
              <div key={a.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 10, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <div>
                  <strong>{a.title}</strong> {Number(a.amount) > 0 && <code>(${Number(a.amount).toLocaleString()})</code>}
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>Requested by {a.requested_by}{a.decided_by ? ` • Decided by ${a.decided_by}` : ''}</div>
                </div>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <span className={`badge ${a.status === 'approved' ? 'badge-active' : a.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{a.status}</span>
                  {a.status === 'pending' && (
                    <>
                      <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => decideApproval.mutate({ id: a.id, status: 'approved' })}>Approve</button>
                      <button className="btn btn-danger" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => decideApproval.mutate({ id: a.id, status: 'rejected' })}>Reject</button>
                    </>
                  )}
                </div>
              </div>
            ))}
            {(q.data?.approvals ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No approval workflows submitted for this package yet.</div>}
          </div>
        </div>
      )}

      {panel === 'goals' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addGoal.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="KPI / OKR Metric (e.g. On-Time SLA)" value={goalMetric} onChange={(e) => setGoalMetric(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Target" value={goalTarget} onChange={(e) => setGoalTarget(e.target.value)} required />
              <input className="input" style={{ width: 70 }} placeholder="Unit" value={goalUnit} onChange={(e) => setGoalUnit(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit">Add KPI Target</button>
          </form>
          <div style={{ display: 'grid', gap: 10 }}>
            {(q.data?.goals ?? []).map((g) => {
              const curr = Number(g.current_value);
              const targ = Math.max(0.01, Number(g.target_value));
              const pct = Math.min(100, Math.round((curr / targ) * 100));
              return (
                <div key={g.id} style={{ padding: '10px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
                    <strong>{g.metric_name}</strong>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                      <span style={{ fontSize: 12.5 }}><strong>{curr}</strong> / {targ} {g.unit} ({pct}%)</span>
                      <button
                        className="btn btn-outline"
                        style={{ padding: '2px 8px', fontSize: 11 }}
                        onClick={() => bumpGoal.mutate({ id: g.id, current_value: Math.min(targ, curr + Math.max(1, Math.round(targ * 0.1))) })}
                      >
                        +10%
                      </button>
                      <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delGoal.mutate(g.id)}>✕</button>
                    </div>
                  </div>
                  <div style={{ height: 7, borderRadius: 999, background: 'var(--slate-200)', overflow: 'hidden' }}>
                    <div style={{ height: '100%', width: `${pct}%`, background: 'linear-gradient(90deg, #e00000, #ff4d4d)', borderRadius: 999, transition: 'width 0.2s ease' }} />
                  </div>
                </div>
              );
            })}
            {(q.data?.goals ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No KPI targets configured for this package yet.</div>}
          </div>
        </div>
      )}

      {panel === 'budgets' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addBudget.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder={`Cost center in ${appSlug} (e.g. Ops Capex)`} value={bCenter} onChange={(e) => setBCenter(e.target.value)} required />
            <input className="input" placeholder="Fiscal Period (e.g. FY2026-Q1)" value={bPeriod} onChange={(e) => setBPeriod(e.target.value)} />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" step="0.01" placeholder="Allocated ($)" value={bAlloc} onChange={(e) => setBAlloc(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Add Budget</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 10 }}>
            {(q.data?.budgets ?? []).map((b) => {
              const alloc = Math.max(0.01, Number(b.allocated_amount));
              const spent = Number(b.spent_amount);
              const pct = Math.min(100, Math.round((spent / alloc) * 100));
              return (
                <div key={b.id} style={{ padding: '10px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6, flexWrap: 'wrap', gap: 8 }}>
                    <div>
                      <strong>{b.cost_center}</strong> <span className="badge badge-muted">{b.fiscal_period}</span>{' '}
                      <span className={`badge ${b.status === 'over_budget' ? 'badge-danger' : b.status === 'warning' ? 'badge-warn' : 'badge-active'}`}>{b.status.replace('_', ' ')}</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                      <span style={{ fontSize: 12.5 }}><strong>${spent.toLocaleString()}</strong> / ${alloc.toLocaleString()} ({pct}%)</span>
                      <button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => spendBudget.mutate({ id: b.id, add_spend: Math.max(100, Math.round(alloc * 0.1)) })}>+10% Spend</button>
                      <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delBudget.mutate(b.id)}>✕</button>
                    </div>
                  </div>
                  <div style={{ height: 7, borderRadius: 999, background: 'var(--slate-200)', overflow: 'hidden' }}>
                    <div style={{ height: '100%', width: `${pct}%`, background: b.status === 'over_budget' ? '#dc2626' : b.status === 'warning' ? '#f59e0b' : '#10b981', borderRadius: 999 }} />
                  </div>
                </div>
              );
            })}
            {(q.data?.budgets ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No cost-center budgets configured for {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'slas' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addSla.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder={`Log SLA / operational blocker in ${appSlug}...`} value={slaTitle} onChange={(e) => setSlaTitle(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <select className="select" value={slaSev} onChange={(e) => setSlaSev(e.target.value as 'low' | 'medium' | 'high' | 'critical')}>
                <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option>
              </select>
              <input className="input" type="number" min={1} placeholder="Target hrs" value={slaHours} onChange={(e) => setSlaHours(e.target.value)} />
            </div>
            <button className="btn btn-teal" type="submit">Track SLA</button>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.slas ?? []).map((s) => (
              <div key={s.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)', flexWrap: 'wrap' }}>
                <div>
                  <strong>{s.title}</strong> <span className={`badge ${s.severity === 'critical' || s.severity === 'high' ? 'badge-danger' : 'badge-warn'}`}>{s.severity}</span>{' '}
                  <span className={`badge ${s.status === 'resolved' ? 'badge-active' : s.status === 'escalated' ? 'badge-danger' : 'badge-muted'}`}>{s.status}</span>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>Target SLA: {s.target_hours}h • Owner: {s.owner || 'Unassigned'}</div>
                </div>
                <div style={{ display: 'flex', gap: 6 }}>
                  {s.status !== 'resolved' && s.status !== 'escalated' && (
                    <button className="btn btn-danger" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => setSlaStatus.mutate({ id: s.id, status: 'escalated' })}>Escalate</button>
                  )}
                  {s.status !== 'resolved' && (
                    <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => setSlaStatus.mutate({ id: s.id, status: 'resolved' })}>Resolve</button>
                  )}
                  <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => delSla.mutate(s.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.slas ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No SLA issues or escalations logged for {appSlug}.</div>}
          </div>
        </div>
      )}

      {panel === 'docs' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addDoc.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Document / SOP / Policy title" value={docTitle} onChange={(e) => setDocTitle(e.target.value)} required />
            <select className="select" value={docType} onChange={(e) => setDocType(e.target.value as 'sop' | 'policy' | 'contract' | 'certificate' | 'report')}>
              <option value="sop">SOP</option><option value="policy">Policy</option><option value="contract">Contract</option><option value="certificate">Certificate</option><option value="report">Report</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Reference URL / Path (optional)" value={docUrl} onChange={(e) => setDocUrl(e.target.value)} />
              <button className="btn btn-teal" type="submit">Add Doc</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.documents ?? []).map((d) => (
              <div key={d.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <div>
                  <strong>{d.title}</strong> <span className="badge badge-muted">{d.doc_type.toUpperCase()}</span> <span className="badge badge-active">v{d.version}</span>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>Owner: {d.owner || 'Team'}{d.reference_url ? ` • Ref: ${d.reference_url}` : ''}</div>
                </div>
                <div style={{ display: 'flex', gap: 6 }}>
                  <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => bumpDoc.mutate(d.id)}>+0.1 Ver</button>
                  <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => delDoc.mutate(d.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.documents ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No SOPs or compliance documents attached to {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'webhooks' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addWebhook.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Webhook name (e.g. Slack Alert)" value={whName} onChange={(e) => setWhName(e.target.value)} required />
            <input className="input" placeholder={`Event (e.g. ${appSlug}.record.updated)`} value={whEvent} onChange={(e) => setWhEvent(e.target.value)} />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="https://hooks.example.com/..." value={whUrl} onChange={(e) => setWhUrl(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Add Hook</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.webhooks ?? []).map((w) => (
              <div key={w.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)', flexWrap: 'wrap' }}>
                <div>
                  <strong>{w.name}</strong> <code>{w.event_trigger}</code> <span className={`badge ${w.is_active ? 'badge-active' : 'badge-warn'}`}>{w.is_active ? 'active' : 'paused'}</span>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{w.target_url} • Deliveries: <strong>{w.delivery_count}</strong></div>
                </div>
                <div style={{ display: 'flex', gap: 6 }}>
                  <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => testWebhook.mutate(w.id)}><Zap size={11} /> Test Fire</button>
                  <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => toggleWebhook.mutate(w.id)}>{w.is_active ? 'Pause' : 'Resume'}</button>
                  <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => delWebhook.mutate(w.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.webhooks ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No outbound webhooks configured for {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'fields' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addCf.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Field Name (e.g. Cost Center)" value={cfName} onChange={(e) => setCfName(e.target.value)} required />
            <select className="select" value={cfType} onChange={(e) => setCfType(e.target.value as 'text' | 'number' | 'date' | 'boolean')}>
              <option value="text">Text</option><option value="number">Number</option><option value="date">Date</option><option value="boolean">Boolean</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Value / Default" value={cfVal} onChange={(e) => setCfVal(e.target.value)} />
              <button className="btn btn-teal" type="submit">Add Field</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 6 }}>
            {(q.data?.custom_fields ?? []).map((f) => (
              <div key={f.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '7px 10px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <div>
                  <strong>{f.field_name}</strong> <span className="badge badge-muted">{f.field_type}</span>
                  {f.field_value && <span style={{ marginLeft: 8, fontSize: 13 }}><code>{f.field_value}</code></span>}
                </div>
                <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delCf.mutate(f.id)}>✕</button>
              </div>
            ))}
            {(q.data?.custom_fields ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No custom fields defined for {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'jobs' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addJob.mutate(); }} className="grid-3" style={{ marginBottom: 12 }}>
            <input className="input" placeholder="Scheduled Job Name" value={jobName} onChange={(e) => setJobName(e.target.value)} required />
            <select className="select" value={jobFreq} onChange={(e) => setJobFreq(e.target.value as 'daily' | 'weekly' | 'monthly')}>
              <option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option>
            </select>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Action summary..." value={jobAction} onChange={(e) => setJobAction(e.target.value)} required />
              <button className="btn btn-teal" type="submit">Schedule</button>
            </div>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.schedules ?? []).map((j) => (
              <div key={j.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)' }}>
                <div>
                  <strong>{j.job_name}</strong> <span className="badge badge-muted">{j.frequency}</span> <span className={`badge ${j.is_active ? 'badge-active' : 'badge-warn'}`}>{j.is_active ? 'active' : 'paused'}</span>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)', marginTop: 2 }}>
                    {j.action_summary} • Runs: <strong>{j.run_count}</strong>{j.last_run_at ? ` • Last: ${new Date(j.last_run_at).toLocaleString()}` : ''}
                  </div>
                </div>
                <div style={{ display: 'flex', gap: 6 }}>
                  <button className="btn btn-teal" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => runJob.mutate(j.id)}><Play size={11} /> Run</button>
                  <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => toggleJob.mutate(j.id)}>{j.is_active ? 'Pause' : 'Resume'}</button>
                  <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => delJob.mutate(j.id)}>✕</button>
                </div>
              </div>
            ))}
            {(q.data?.schedules ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No recurring jobs scheduled for {appSlug} yet.</div>}
          </div>
        </div>
      )}

      {panel === 'notes' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <form onSubmit={(e) => { e.preventDefault(); addNote.mutate(); }} style={{ display: 'flex', gap: 8, marginBottom: 12 }}>
            <input className="input" placeholder={`Pin an operational note or SOP reminder for ${appSlug}...`} value={noteBody} onChange={(e) => setNoteBody(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Pin Note</button>
          </form>
          <div style={{ display: 'grid', gap: 8 }}>
            {(q.data?.notes ?? []).map((n) => (
              <div key={n.id} style={{ padding: '8px 12px', borderRadius: 8, border: '1px solid var(--slate-200)', display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 10 }}>
                <div>
                  <div style={{ fontSize: 11.5, color: 'var(--slate-500)', marginBottom: 2 }}>{n.author} • {new Date(n.created_at).toLocaleString()}</div>
                  <div style={{ fontSize: 13 }}>{n.body}</div>
                </div>
                <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => delNote.mutate(n.id)}>✕</button>
              </div>
            ))}
            {(q.data?.notes ?? []).length === 0 && <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No pinned team notes for this package yet.</div>}
          </div>
        </div>
      )}

      {panel === 'audit' && (
        <div className="card" style={{ marginTop: 10, marginBottom: 0 }}>
          <h4 style={{ margin: '0 0 10px', fontSize: 13.5 }}>Recent Activity & Security Audit ({appSlug})</h4>
          {(q.data?.recent_audit ?? []).length === 0 ? (
            <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>No package-specific audit events recorded yet.</div>
          ) : (
            <table className="table">
              <thead><tr><th>Time</th><th>Action</th><th>Resource</th><th>Outcome</th></tr></thead>
              <tbody>
                {(q.data?.recent_audit ?? []).map((ev) => (
                  <tr key={ev.id}>
                    <td>{new Date(ev.occurred_at).toLocaleString()}</td>
                    <td><code>{ev.action}</code></td>
                    <td>{ev.resource_type ? `${ev.resource_type}#${ev.resource_id}` : '—'}</td>
                    <td><span className={`badge ${ev.outcome === 'allowed' ? 'badge-active' : 'badge-danger'}`}>{ev.outcome}</span></td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      )}
    </div>
  );
}
