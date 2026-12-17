import { Suspense, useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Activity,
  BedDouble,
  Bell,
  BookOpen,
  Bot,
  Briefcase,
  Building2,
  CheckCircle2,
  ClipboardCheck,
  Code2,
  Compass,
  Cpu,
  Crown,
  Database,
  Download,
  Eye,
  EyeOff,
  Factory,
  FileText,
  FlaskConical,
  Globe2,
  GraduationCap,
  Grid,
  HardHat,
  HeartHandshake,
  KeyRound,
  Landmark,
  LayoutDashboard,
  LogOut,
  Megaphone,
  Menu,
  Monitor,
  Moon,
  Package,
  Palette,
  Plane,
  Printer,
  Radio,
  Receipt,
  Scale,
  Search,
  ShieldAlert,
  ShieldCheck,
  ShoppingBag,
  ShoppingCart,
  Stethoscope,
  Store,
  Sun,
  Terminal,
  TrendingUp,
  Truck,
  UserPlus,
  Users,
  Wallet,
  Wrench,
  X,
  Zap,
} from 'lucide-react';
import { ApiError, apiRequest, setMemoryToken } from './lib/api';
import { appRegistry } from './appRegistry';
import { ErrorBoundary } from './components/ErrorBoundary';
import { AuditSecurityCenter } from './components/AuditSecurityCenter';
import { applyFavicon, type PlatformBranding } from './components/BrandingCmsEditor';
import { DeveloperConsole } from './components/DeveloperConsole';
import { ModuleWorkspace } from './components/ModuleWorkspace';
import { PackageToolkit } from './components/PackageToolkit';
import { PlatformCoreHub } from './components/PlatformCoreHub';
import { SuperAdminConsole } from './components/SuperAdminConsole';

interface UserSummary { id: number; name: string; email: string; is_super_admin?: boolean; is_developer?: boolean; }
interface TenantSummary { id: number; slug: string; name: string; is_owner?: boolean; }

interface WorkspaceContextResponse {
  tenant: { id: number; slug: string; name: string; currency: string; timezone: string };
  active_company_id: number;
  companies: Array<{ id: number; code: string; name: string; currency: string }>;
  is_owner: boolean;
  permissions: string[];
  announcements?: Array<{ id: number; title: string; message: string; severity: string }>;
}

interface WorkspaceApp {
  slug: string; name: string; sku: string; description: string; entry: string; version: string; status: string;
}

interface MarketplaceApp {
  slug: string; name: string; sku: string; description: string; latest_version: string;
  entitled: boolean; installation_status: string; installed_version: string | null;
}

interface DashboardResponse {
  kpis: {
    active_apps: number;
    pending_outbox: number;
    published_outbox: number;
    audit_total: number;
    finance: { journals_count: number; open_receivables: number; open_payables: number; total_revenue: number; total_expenses: number };
    crm: { contacts_count: number; deals_count: number; pipeline_value: number; won_value: number };
    hrms: { employees_count: number; pending_leaves: number };
    operations: { inventory_skus: number; active_work_orders: number; active_projects: number; open_tickets: number; assets_count: number; pos_sales_total: number };
  };
  active_apps: string[];
  recent_activity: Array<{ id: number; action: string; outcome: string; resource_type: string | null; resource_id: string | null; occurred_at: string }>;
}

interface Module150 {
  num: string; name: string; family: string; scope: string; app_slug: string; wave: number; installed: boolean;
}

interface OrgOverview {
  companies: Array<{ id: number; code: string; name: string; currency: string; status: string }>;
  branches: Array<{ id: number; code: string; name: string; status: string }>;
  departments: Array<{ id: number; code: string; name: string; status: string }>;
  roles: Array<{ id: number; slug: string; name: string; permissions_count: number; is_system: boolean }>;
  members?: Array<{ id: number; name: string; email: string; is_owner: boolean; status: string }>;
  number_series?: Array<{ id: number; doc_type: string; prefix: string; next_number: number; padding: number; reset_cycle: string }>;
  fx_rates?: Array<{ id: number; base_currency: string; quote_currency: string; rate: string; effective_date: string }>;
  fiscal_periods?: Array<{ id: number; period_code: string; start_date: string; end_date: string; status: string }>;
}

function appIcon(slug: string) {
  switch (slug) {
    case 'accounting': return <Wallet size={16} />;
    case 'crm': return <TrendingUp size={16} />;
    case 'hrms': return <Users size={16} />;
    case 'inventory': return <Package size={16} />;
    case 'manufacturing': return <Factory size={16} />;
    case 'projects': return <Briefcase size={16} />;
    case 'assets': return <Cpu size={16} />;
    case 'verticals': return <Globe2 size={16} />;
    case 'treasury': return <Landmark size={16} />;
    case 'recruitment': return <UserPlus size={16} />;
    case 'ecommerce': return <ShoppingCart size={16} />;
    case 'logistics': return <Truck size={16} />;
    case 'dms': return <FileText size={16} />;
    case 'automation': return <Bot size={16} />;
    case 'legal': return <Scale size={16} />;
    case 'facility': return <Building2 size={16} />;
    case 'marketing': return <Megaphone size={16} />;
    case 'ehs': return <HardHat size={16} />;
    case 'itsm': return <Monitor size={16} />;
    case 'procurement': return <ShoppingBag size={16} />;
    case 'fieldservice': return <Wrench size={16} />;
    case 'qms': return <ClipboardCheck size={16} />;
    case 'knowledge': return <BookOpen size={16} />;
    case 'iot': return <Radio size={16} />;
    case 'billing': return <Receipt size={16} />;
    case 'maintenance': return <Wrench size={16} />;
    case 'plm': return <FlaskConical size={16} />;
    case 'risk': return <ShieldAlert size={16} />;
    case 'travel': return <Plane size={16} />;
    case 'support': return <HeartHandshake size={16} />;
    case 'construction': return <HardHat size={16} />;
    case 'subcontract': return <Briefcase size={16} />;
    case 'printing': return <Printer size={16} />;
    case 'agency': return <Palette size={16} />;
    case 'itstudio': return <Code2 size={16} />;
    case 'consultancy': return <Compass size={16} />;
    case 'healthcare': return <Stethoscope size={16} />;
    case 'education': return <GraduationCap size={16} />;
    case 'hospitality': return <BedDouble size={16} />;
    case 'realestate': return <KeyRound size={16} />;
    default: return <Grid size={16} />;
  }
}

export default function App() {
  const qc = useQueryClient();
  const [user, setUser] = useState<UserSummary | null>(null);
  const [tenants, setTenants] = useState<TenantSummary[]>([]);
  const [activeTenantId, setActiveTenantId] = useState<number | null>(null);
  const [activeCompanyId, setActiveCompanyId] = useState<number | null>(null);
  const [activeView, setActiveView] = useState<string>('dashboard');
  const [activeModuleNum, setActiveModuleNum] = useState<string | null>(null);

  // Auth form
  const [authMode, setAuthMode] = useState<'register' | 'login'>('register');
  const [authError, setAuthError] = useState<string | null>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [tenantName, setTenantName] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [signupCurrency, setSignupCurrency] = useState('USD');

  // Suspended account modal state
  const [suspendedModal, setSuspendedModal] = useState<{
    tenant_id?: number;
    tenant_name?: string;
    email: string;
    name?: string;
    message: string;
  } | null>(null);
  const [appealText, setAppealText] = useState('');
  const [appealSent, setAppealSent] = useState(false);
  const [appealSending, setAppealSending] = useState(false);

  // Marketplace filter & Quick-Create dropdown
  const [mktSearch, setMktSearch] = useState('');
  const [mktCategory, setMktCategory] = useState('ALL');
  const [detailApp, setDetailApp] = useState<MarketplaceApp | null>(null);
  const [selectedMktSlugs, setSelectedMktSlugs] = useState<string[]>([]);
  const [quickCreateOpen, setQuickCreateOpen] = useState(false);

  // Command palette, theme, notifications & 150-module search
  const [cmdOpen, setCmdOpen] = useState(false);
  const [notifOpen, setNotifOpen] = useState(false);
  const [notifTab, setNotifTab] = useState<'all' | 'unread' | 'alerts' | 'activity'>('all');
  const [notifCompose, setNotifCompose] = useState(false);
  const [newNotifTitle, setNewNotifTitle] = useState('');
  const [newNotifMsg, setNewNotifMsg] = useState('');
  const [newNotifSev, setNewNotifSev] = useState<'info' | 'warning' | 'critical'>('info');
  const [darkMode, setDarkMode] = useState(false);
  const [pinnedApps, setPinnedApps] = useState<string[]>(() => {
    try {
      const saved = localStorage.getItem('boltoni_pinned_apps');
      return saved ? JSON.parse(saved) : [];
    } catch {
      return [];
    }
  });

  function togglePinApp(slug: string) {
    setPinnedApps((prev) => {
      const next = prev.includes(slug) ? prev.filter((s) => s !== slug) : [slug, ...prev];
      try { localStorage.setItem('boltoni_pinned_apps', JSON.stringify(next)); } catch { /* ignore */ }
      return next;
    });
  }
  const [cmdQuery, setCmdQuery] = useState('');
  const [modSearch, setModSearch] = useState('');
  const [modFamily, setModFamily] = useState('ALL');
  const [modScope, setModScope] = useState<'active' | 'all'>('active');
  const [modPage, setModPage] = useState(1);
  const [modPageSize, setModPageSize] = useState(100);
  const [modPageMode, setModPageMode] = useState<'25' | '50' | '100' | '200' | 'custom'>('100');
  const [customPageInput, setCustomPageInput] = useState('100');

  // Org admin forms
  const [branchCode, setBranchCode] = useState('');
  const [branchName, setBranchName] = useState('');
  const [nsDocType, setNsDocType] = useState('INVOICE');
  const [nsPrefix, setNsPrefix] = useState('INV-');
  const [fxQuote, setFxQuote] = useState('EUR');
  const [fxRate, setFxRate] = useState('0.92');
  const [fpCode, setFpCode] = useState('FY2026-Q1');
  const [fpStart, setFpStart] = useState('2026-01-01');
  const [fpEnd, setFpEnd] = useState('2026-03-31');
  const [deptCode, setDeptCode] = useState('');
  const [deptName, setDeptName] = useState('');
  const [invName, setInvName] = useState('');
  const [invEmail, setInvEmail] = useState('');
  const [invPass, setInvPass] = useState('');

  useEffect(() => {
    document.body.classList.toggle('theme-dark', darkMode);
  }, [darkMode]);

  const [scrollPct, setScrollPct] = useState(0);
  useEffect(() => {
    const onScroll = () => {
      const el = document.documentElement;
      const max = el.scrollHeight - el.clientHeight;
      setScrollPct(max > 0 ? Math.min(100, Math.round((window.scrollY / max) * 100)) : 0);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    return () => window.removeEventListener('scroll', onScroll);
  }, [activeView]);

  const [notice, setNotice] = useState<string | null>(null);

  useEffect(() => {
    if (!notice) return;
    const timer = window.setTimeout(() => setNotice(null), 5500);
    return () => window.clearTimeout(timer);
  }, [notice]);

  // Automatic global frontend error telemetry -> Developer Portal
  useEffect(() => {
    const onError = (e: ErrorEvent) => {
      apiRequest('/api/v1/telemetry/frontend-error', {
        method: 'POST',
        body: {
          error_type: 'window_error',
          message: e.message || 'Uncaught window error',
          stack_trace: e.error?.stack ?? `${e.filename}:${e.lineno}:${e.colno}`,
          page_url: window.location.href,
          component: 'window',
          tenant_id: activeTenantId,
        },
      }).catch(() => undefined);
    };
    const onRejection = (e: PromiseRejectionEvent) => {
      const reason = e.reason instanceof Error ? e.reason.message : String(e.reason ?? 'Unhandled rejection');
      apiRequest('/api/v1/telemetry/frontend-error', {
        method: 'POST',
        body: {
          error_type: 'unhandled_rejection',
          message: reason.slice(0, 480),
          stack_trace: e.reason instanceof Error ? e.reason.stack : undefined,
          page_url: window.location.href,
          component: 'promise',
          tenant_id: activeTenantId,
        },
      }).catch(() => undefined);
    };
    window.addEventListener('error', onError);
    window.addEventListener('unhandledrejection', onRejection);
    return () => {
      window.removeEventListener('error', onError);
      window.removeEventListener('unhandledrejection', onRejection);
    };
  }, [activeTenantId]);

  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [deferredInstallPrompt, setDeferredInstallPrompt] = useState<{ prompt: () => Promise<void>; userChoice: Promise<{ outcome: string }> } | null>(null);
  const [isPwaInstalled, setIsPwaInstalled] = useState(() =>
    typeof window !== 'undefined' && window.matchMedia?.('(display-mode: standalone)').matches
  );

  useEffect(() => {
    setMobileNavOpen(false);
  }, [activeView]);

  useEffect(() => {
    const onBeforeInstall = (e: Event) => {
      e.preventDefault();
      setDeferredInstallPrompt(e as unknown as { prompt: () => Promise<void>; userChoice: Promise<{ outcome: string }> });
    };
    const onInstalled = () => {
      setIsPwaInstalled(true);
      setDeferredInstallPrompt(null);
      setNotice('Boltoni ERP Marketplace installed as an app!');
    };
    window.addEventListener('beforeinstallprompt', onBeforeInstall);
    window.addEventListener('appinstalled', onInstalled);
    return () => {
      window.removeEventListener('beforeinstallprompt', onBeforeInstall);
      window.removeEventListener('appinstalled', onInstalled);
    };
  }, []);

  async function handleInstallPwa() {
    if (!deferredInstallPrompt) return;
    await deferredInstallPrompt.prompt();
    const choice = await deferredInstallPrompt.userChoice;
    if (choice.outcome === 'accepted') {
      setDeferredInstallPrompt(null);
    }
  }

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setCmdOpen((v) => !v);
      } else if (e.key === 'Escape') {
        setCmdOpen(false);
        setMobileNavOpen(false);
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  const ctxHeaders = { tenantId: activeTenantId, companyId: activeCompanyId };

  const brandingQuery = useQuery({
    queryKey: ['public', 'branding'],
    queryFn: () => apiRequest<{ data: PlatformBranding }>('/api/v1/public/branding'),
    staleTime: 60_000,
  });
  const brand = brandingQuery.data?.data;

  useEffect(() => {
    if (!brand) return;
    const root = document.documentElement;
    if (brand.primary_color) root.style.setProperty('--brand-red', brand.primary_color);
    if (brand.secondary_color) root.style.setProperty('--sidebar-bg', brand.secondary_color);
    if (brand.accent_color) root.style.setProperty('--accent-color', brand.accent_color);
    if (brand.logo_url) applyFavicon(brand.logo_url);
    if (brand.brand_name) {
      document.title = brand.brand_subtitle
        ? `${brand.brand_name} — ${brand.brand_subtitle}`
        : brand.brand_name;
    }
    if (brand.font_family) {
      if (brand.font_family !== 'System UI') {
        const id = 'boltoni-google-font';
        let link = document.getElementById(id) as HTMLLinkElement | null;
        if (!link) {
          link = document.createElement('link');
          link.id = id;
          link.rel = 'stylesheet';
          document.head.appendChild(link);
        }
        link.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(brand.font_family)}:wght@400;500;600;700;800&display=swap`;
        document.body.style.fontFamily = `'${brand.font_family}', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`;
      } else {
        document.body.style.fontFamily = `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`;
      }
    }
    const styleId = 'boltoni-custom-cms-css';
    let styleEl = document.getElementById(styleId) as HTMLStyleElement | null;
    if (brand.custom_css && brand.custom_css.trim() !== '') {
      if (!styleEl) {
        styleEl = document.createElement('style');
        styleEl.id = styleId;
        document.head.appendChild(styleEl);
      }
      styleEl.textContent = brand.custom_css;
    } else if (styleEl) {
      styleEl.remove();
    }
  }, [brand]);

  const workspaceCtx = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', activeCompanyId, 'context'],
    queryFn: () => apiRequest<WorkspaceContextResponse>('/api/v1/workspace/context', { context: ctxHeaders }),
    enabled: user !== null && activeTenantId !== null,
  });

  const resolvedCompanyId = activeCompanyId ?? workspaceCtx.data?.active_company_id ?? null;
  const fullCtx = { tenantId: activeTenantId, companyId: resolvedCompanyId };

  const workspaceApps = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'workspace-apps'],
    queryFn: () => apiRequest<{ apps: WorkspaceApp[] }>('/api/v1/workspace/apps', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null,
  });

  const dashboardQuery = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'dashboard'],
    queryFn: () => apiRequest<DashboardResponse>('/api/v1/workspace/dashboard', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null && activeView === 'dashboard',
  });

  const modules150Query = useQuery({
    queryKey: ['tenant', activeTenantId, 'modules-150'],
    queryFn: () => apiRequest<{ total: number; modules: Module150[] }>('/api/v1/workspace/modules-150', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null,
  });

  const orgQuery = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'org'],
    queryFn: () => apiRequest<OrgOverview>('/api/v1/workspace/organization', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null && activeView === 'organization',
  });

  const marketplaceApps = useQuery({
    queryKey: ['tenant', activeTenantId, 'marketplace'],
    queryFn: () => apiRequest<{ apps: MarketplaceApp[] }>('/api/v1/apps', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null && activeView === 'marketplace',
  });

  const notificationsQuery = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'notifications'],
    queryFn: () =>
      apiRequest<{
        notifications: Array<{
          id: string;
          numeric_id: number | null;
          source: 'stored' | 'live';
          category: string;
          severity: 'info' | 'success' | 'warning' | 'critical';
          title: string;
          message: string;
          app_slug: string | null;
          is_read: boolean;
          occurred_at: string;
        }>;
        unread_count: number;
        counts: { total: number; unread: number; critical: number; warning: number };
      }>('/api/v1/workspace/notifications', { context: fullCtx }),
    enabled: user !== null && activeTenantId !== null,
    refetchInterval: 30000,
  });

  const markNotifRead = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/notifications/${id}/read`, { method: 'POST', context: fullCtx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'notifications'] }),
  });

  const markAllNotifRead = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/notifications/read-all', { method: 'POST', context: fullCtx }),
    onSuccess: () => {
      setNotice('All notifications marked as read.');
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'notifications'] });
    },
  });

  const createNotif = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/workspace/notifications', {
        method: 'POST',
        context: fullCtx,
        body: { title: newNotifTitle, message: newNotifMsg, severity: newNotifSev, category: 'Workspace Alert' },
      }),
    onSuccess: () => {
      setNewNotifTitle('');
      setNewNotifMsg('');
      setNotifCompose(false);
      setNotice('Workspace notification posted.');
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'notifications'] });
    },
  });

  const globalSearchQuery = useQuery({
    queryKey: ['tenant', activeTenantId, 'company', resolvedCompanyId, 'global-search', cmdQuery],
    queryFn: () =>
      apiRequest<{ results: Array<{ app_slug: string; type: string; id: number; label: string; sub: string }> }>(
        `/api/v1/workspace/global-search?q=${encodeURIComponent(cmdQuery.trim())}`,
        { context: fullCtx },
      ),
    enabled: user !== null && activeTenantId !== null && cmdOpen && cmdQuery.trim().length >= 2,
  });

  const appAction = useMutation({
    mutationFn: ({ slug, action }: { slug: string; action: 'entitle' | 'install' | 'disable' | 'activate' | 'uninstall' }) =>
      apiRequest(`/api/v1/apps/${slug}/${action}`, {
        method: 'POST',
        context: {
          ...fullCtx,
          idempotencyKey: action === 'install' ? `install-${activeTenantId}-${slug}` : undefined,
        },
      }),
    onSuccess: (_data, vars) => {
      setNotice(`Application '${vars.slug}' ${vars.action} completed.`);
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const installAllSuite = useMutation({
    mutationFn: async () => {
      const slugs = [
        'accounting', 'crm', 'hrms', 'inventory', 'manufacturing', 'projects', 'assets', 'verticals',
        'treasury', 'recruitment', 'ecommerce', 'logistics', 'dms', 'automation',
        'legal', 'facility', 'marketing', 'ehs', 'itsm',
        'procurement', 'fieldservice', 'qms', 'knowledge', 'iot',
        'billing', 'maintenance', 'plm', 'risk', 'travel', 'support',
        'construction', 'subcontract', 'printing', 'agency', 'itstudio', 'consultancy',
        'healthcare', 'education', 'hospitality', 'realestate',
      ];
      for (const slug of slugs) {
        await apiRequest(`/api/v1/apps/${slug}/entitle`, { method: 'POST', context: fullCtx });
        await apiRequest(`/api/v1/apps/${slug}/install`, { method: 'POST', context: fullCtx });
      }
    },
    onSuccess: () => {
      setNotice('Full Boltoni ERP Marketplace Suite (All 40 Installable Applications) provisioned and active!');
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const bulkUninstallApps = useMutation({
    mutationFn: (payload: { slugs?: string[]; all?: boolean }) =>
      apiRequest<{ uninstalled_count: number }>('/api/v1/apps/bulk-uninstall', {
        method: 'POST',
        context: fullCtx,
        body: payload,
      }),
    onSuccess: (res) => {
      setSelectedMktSlugs([]);
      setNotice(`Bulk uninstall complete: ${res.uninstalled_count} application(s) uninstalled (tenant data safely preserved).`);
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const dispatchOutbox = useMutation({
    mutationFn: () => apiRequest<{ stats: { dispatched: number } }>('/api/v1/outbox/dispatch', { method: 'POST', context: fullCtx }),
    onSuccess: (res) => {
      setNotice(`Outbox bus synchronized: ${res.stats.dispatched} cross-module event(s) delivered.`);
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
  });

  const createBranch = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/branches', { method: 'POST', context: fullCtx, body: { code: branchCode, name: branchName } }),
    onSuccess: () => { setBranchCode(''); setBranchName(''); qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const saveNumberSeries = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/number-series', { method: 'POST', context: fullCtx, body: { doc_type: nsDocType, prefix: nsPrefix } }),
    onSuccess: () => { setNotice(`Numbering series saved for ${nsDocType}.`); qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const saveFxRate = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/fx-rates', { method: 'POST', context: fullCtx, body: { base_currency: currency, quote_currency: fxQuote, rate: Number(fxRate) } }),
    onSuccess: () => { setNotice(`FX rate ${currency}/${fxQuote} updated.`); qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const saveFiscalPeriod = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/fiscal-periods', { method: 'POST', context: fullCtx, body: { period_code: fpCode, start_date: fpStart, end_date: fpEnd } }),
    onSuccess: () => { setNotice(`Fiscal period ${fpCode} created.`); qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const toggleFiscalPeriod = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/workspace/fiscal-periods/${id}/toggle`, { method: 'POST', context: fullCtx }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const createDept = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/departments', { method: 'POST', context: fullCtx, body: { code: deptCode, name: deptName } }),
    onSuccess: () => { setDeptCode(''); setDeptName(''); qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] }); },
  });

  const inviteMember = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/members', { method: 'POST', context: fullCtx, body: { name: invName, email: invEmail, password: invPass } }),
    onSuccess: () => {
      setInvName(''); setInvEmail(''); setInvPass('');
      setNotice('Team member invited and granted workspace access.');
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  const seedDemo = useMutation({
    mutationFn: () => apiRequest('/api/v1/workspace/seed-demo', { method: 'POST', context: fullCtx }),
    onSuccess: () => {
      setNotice('Enterprise sample dataset loaded across Accounting, CRM, HRMS, Treasury & E-Commerce!');
      qc.invalidateQueries({ queryKey: ['tenant', activeTenantId] });
    },
    onError: (e: Error) => setNotice(`Error: ${e.message}`),
  });

  async function handleAuthSubmit(e: React.FormEvent) {
    e.preventDefault();
    setAuthError(null);
    try {
      if (authMode === 'register') {
        const res = await apiRequest<{ user: UserSummary; tenant: TenantSummary; company: { id: number }; token: string }>('/api/v1/auth/register', {
          method: 'POST',
          body: { name, email, password, tenant_name: tenantName, company_name: companyName || `${tenantName} HQ`, currency: signupCurrency },
        });
        setMemoryToken(res.token);
        setUser(res.user);
        setTenants([res.tenant]);
        setActiveTenantId(res.tenant.id);
        setActiveCompanyId(res.company.id);
        setActiveView('dashboard');
      } else {
        const res = await apiRequest<{ user: UserSummary; tenants: TenantSummary[]; token: string }>('/api/v1/auth/login', {
          method: 'POST',
          body: { email, password },
        });
        setMemoryToken(res.token);
        setUser(res.user);
        setTenants(res.tenants);
        setActiveTenantId(res.tenants[0]?.id ?? null);
        if (res.user.is_developer && !res.user.is_super_admin) {
          setActiveView('developer-portal');
        }
        setActiveCompanyId(null);
        setActiveView('dashboard');
      }
    } catch (err) {
      if (err instanceof ApiError && err.code === 'account_suspended') {
        setAppealText('');
        setAppealSent(false);
        setSuspendedModal({
          tenant_id: typeof err.payload.tenant_id === 'number' ? err.payload.tenant_id : undefined,
          tenant_name: typeof err.payload.tenant_name === 'string' ? err.payload.tenant_name : undefined,
          email: typeof err.payload.email === 'string' ? err.payload.email : email,
          name: typeof err.payload.name === 'string' ? err.payload.name : undefined,
          message: err.message,
        });
      } else {
        setAuthError((err as Error).message);
      }
    }
  }

  async function handleSendAppeal(e: React.FormEvent) {
    e.preventDefault();
    if (!suspendedModal || !appealText.trim()) return;
    setAppealSending(true);
    try {
      await apiRequest('/api/v1/support/suspension-appeal', {
        method: 'POST',
        body: {
          email: suspendedModal.email,
          name: suspendedModal.name,
          tenant_id: suspendedModal.tenant_id,
          tenant_name: suspendedModal.tenant_name,
          message: appealText.trim(),
        },
      });
      setAppealSent(true);
    } catch (err) {
      setAuthError((err as Error).message);
    } finally {
      setAppealSending(false);
    }
  }

  function handleTenantSwitch(newTenantId: number) {
    qc.cancelQueries();
    qc.clear();
    setActiveTenantId(newTenantId);
    setActiveCompanyId(null);
    setActiveView('dashboard');
  }

  async function handleLogout() {
    try { await apiRequest('/api/v1/auth/logout', { method: 'POST', context: fullCtx }); } catch { /* ignore */ }
    setMemoryToken(null);
    qc.clear();
    setUser(null);
    setTenants([]);
    setActiveTenantId(null);
    setActiveCompanyId(null);
  }

  function openSpecificModule(modNum: string) {
    setCmdOpen(false);
    setActiveModuleNum(modNum);
    setActiveView('module-detail');
  }

  if (!user) {
    const highlightIcons = [
      <Wallet size={16} color={brand?.primary_color || '#ff4d4d'} />,
      <TrendingUp size={16} color={brand?.primary_color || '#ff4d4d'} />,
      <Users size={16} color={brand?.primary_color || '#ff4d4d'} />,
      <Factory size={16} color={brand?.primary_color || '#ff4d4d'} />,
      <Briefcase size={16} color={brand?.primary_color || '#ff4d4d'} />,
      <Bot size={16} color={brand?.primary_color || '#ff4d4d'} />,
    ];
    const cmsHighlights = brand?.feature_highlights?.length
      ? brand.feature_highlights
      : [
          { title: 'Finance, Accounting & Treasury', desc: 'General Ledger, AR/AP Invoices, P&L, Balance Sheet, Budgets, Bank Accounts & Country Tax Packs.' },
          { title: 'CRM, E-Commerce & Retail POS', desc: 'Visual Kanban Deal Pipeline, Leads, Recurring Subscriptions (MRR), Coupons & POS Checkout.' },
          { title: 'HRMS, Payroll, ATS & LMS', desc: 'Employees, Attendance, Leaves, Maker-Checker Payroll Runs, Recruitment Pipeline & Training.' },
          { title: 'Inventory, Manufacturing & TMS', desc: 'Authoritative Stock Ledger, PO Goods Receipt, BOM, Work Orders, QMS & Fleet Shipments.' },
          { title: 'Projects, Helpdesk & Assets', desc: 'Billable Timesheets, SLA Tickets, Fixed Asset Depreciation, Compliance (GRC) & Executive BI.' },
          { title: 'AI Assistant, DMS & 10 Verticals', desc: 'Authorized AI Queries, E-Sign Document Vault, Signed Webhooks & 600-Module Enterprise Catalogue.' },
        ];
    const primaryCol = brand?.primary_color || '#E00000';
    const secondaryCol = brand?.secondary_color || '#0B0D12';
    const logoSrc = brand?.logo_url || 'https://boltoni.com/images/logo/boltonilogo-01.svg';

    return (
      <div className="auth-page">
        <div className="auth-hero" style={{ background: `linear-gradient(155deg, ${secondaryCol} 0%, ${secondaryCol}ee 68%, ${primaryCol}44 100%)` }}>
          <div>
            <div style={{ display: 'inline-flex', background: '#ffffff', padding: '10px 18px', borderRadius: 12, borderLeft: `4px solid ${primaryCol}`, marginBottom: 24 }}>
              <img
                src={logoSrc}
                alt={brand?.brand_name || 'Boltoni ERP Marketplace'}
                style={{ height: 36, width: 'auto', objectFit: 'contain' }}
              />
            </div>

            {brand?.announcement_banner && (
              <div style={{ marginBottom: 16, padding: '8px 14px', borderRadius: 10, background: 'rgba(255,255,255,0.08)', border: `1px solid ${primaryCol}`, color: '#ffffff', fontSize: 12.5 }}>
                {brand.announcement_banner}
              </div>
            )}

            <div style={{ fontSize: 11.5, fontWeight: 800, letterSpacing: '0.14em', textTransform: 'uppercase', color: primaryCol, marginBottom: 10 }}>
              {brand?.hero_badge || 'Boltoni ERP Marketplace • Enterprise SaaS'}
            </div>
            <h1 style={{ margin: 0, fontSize: 32, lineHeight: 1.18, fontWeight: 800, color: '#ffffff', maxWidth: 540 }}>
              {brand?.hero_headline || 'Independent Business Applications. One Unified Enterprise Core.'}
            </h1>
            <p style={{ margin: '14px 0 0', fontSize: 14.5, lineHeight: 1.6, color: '#cbd5e1', maxWidth: 520 }}>
              {brand?.hero_description || 'Activate any combination of 40 modular ERP applications and 600 enterprise functions per workspace — backed by strict multi-tenant isolation, RBAC, and double-entry financial integrity.'}
            </p>

            <div className="auth-feature-grid">
              {cmsHighlights.map((f, idx) => (
                <div className="auth-feature-item" key={`${f.title}-${idx}`}>
                  <div className="auth-feature-title">{highlightIcons[idx % highlightIcons.length]} {f.title}</div>
                  <div className="auth-feature-desc">{f.desc}</div>
                </div>
              ))}
            </div>
          </div>

          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 16, paddingTop: 24, marginTop: 28, borderTop: '1px solid rgba(255,255,255,0.08)', fontSize: 12, color: '#9ca3af' }}>
            <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
              <CheckCircle2 size={14} color={primaryCol} /> {brand?.footer_text || 'Strict Multi-Tenant Isolation • Role-Based Access Control • Immutable Ledger & Audit Trail • Outbox Event Fabric'}
            </span>
          </div>
        </div>

        <div className="auth-form-pane">
          <div className="auth-card">
            <div style={{ marginBottom: 20 }}>
              <div style={{ fontSize: 11, fontWeight: 800, letterSpacing: '0.1em', color: 'var(--brand-red)', textTransform: 'uppercase' }}>
                {authMode === 'register' ? 'New Enterprise Workspace' : 'Workspace Access'}
              </div>
              <h2 style={{ margin: '4px 0 0', fontSize: 22, color: 'var(--slate-900)' }}>
                {authMode === 'register'
                  ? (brand?.signup_title || 'Create Your Boltoni ERP Account')
                  : (brand?.login_title || 'Sign In to Boltoni ERP')}
              </h2>
              <p style={{ margin: '5px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
                {authMode === 'register'
                  ? (brand?.signup_subtitle || 'Provision your tenant, legal entity, and modular ERP marketplace in seconds.')
                  : (brand?.login_subtitle || 'Access your Executive Dashboard, 600 modules, and active business apps.')}
              </p>
            </div>

            <div className="tabs">
              <button className={`tab-btn ${authMode === 'register' ? 'active' : ''}`} type="button" onClick={() => { setAuthMode('register'); setAuthError(null); }}>
                Create Workspace
              </button>
              <button className={`tab-btn ${authMode === 'login' ? 'active' : ''}`} type="button" onClick={() => { setAuthMode('login'); setAuthError(null); }}>
                Sign In
              </button>
            </div>

            {authError && <div className="alert alert-error">{authError}</div>}

            <form onSubmit={handleAuthSubmit} style={{ display: 'flex', flexDirection: 'column', gap: 13 }}>
              {authMode === 'register' && (
                <>
                  <div>
                    <label className="label">Full Name</label>
                    <input className="input" value={name} onChange={(e) => setName(e.target.value)} required placeholder="Alan Shaju" />
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10 }}>
                    <div>
                      <label className="label">Workspace / Tenant</label>
                      <input className="input" value={tenantName} onChange={(e) => setTenantName(e.target.value)} required placeholder="Boltoni Global" />
                    </div>
                    <div>
                      <label className="label">Base Currency</label>
                      <select className="select" value={signupCurrency} onChange={(e) => setSignupCurrency(e.target.value)}>
                        <option value="USD">USD ($)</option>
                        <option value="INR">INR (₹)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="AED">AED (د.إ)</option>
                      </select>
                    </div>
                  </div>
                  <div>
                    <label className="label">Primary Legal Entity / Company</label>
                    <input className="input" value={companyName} onChange={(e) => setCompanyName(e.target.value)} placeholder="Boltoni HQ Pvt Ltd" />
                  </div>
                </>
              )}

              <div>
                <label className="label">Work Email</label>
                <input className="input" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required placeholder="admin@boltoni.com" />
              </div>

              <div>
                <label className="label">Password</label>
                <div className="password-wrap">
                  <input
                    className="input"
                    type={showPassword ? 'text' : 'password'}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    required
                    minLength={8}
                    placeholder="Enter at least 8 characters"
                  />
                  <button
                    type="button"
                    className="password-toggle"
                    aria-label={showPassword ? 'Hide password' : 'Show password'}
                    title={showPassword ? 'Hide password' : 'Show password'}
                    onClick={() => setShowPassword((v) => !v)}
                  >
                    {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                  </button>
                </div>
                {authMode === 'register' && (
                  <div style={{ fontSize: 11.5, color: password.length >= 8 ? 'var(--green-700)' : 'var(--slate-500)', marginTop: 4 }}>
                    {password.length >= 8 ? '✓ Strong length requirement met (8+ characters)' : 'Minimum 8 characters required • Hashed with Argon2id/Bcrypt'}
                  </div>
                )}
              </div>

              <button className="btn btn-teal" type="submit" style={{ marginTop: 6, padding: '11px 16px', fontSize: 14 }}>
                {authMode === 'register' ? 'Provision Boltoni Workspace →' : 'Sign In to Workspace →'}
              </button>
            </form>
          </div>
        </div>

        {suspendedModal && (
          <div className="modal-backdrop" onClick={() => setSuspendedModal(null)}>
            <div className="command-modal" style={{ maxWidth: 500, padding: 26 }} onClick={(e) => e.stopPropagation()}>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 12 }}>
                <span className="badge badge-danger">Account Suspended</span>
                <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setSuspendedModal(null)}>Close</button>
              </div>
              <h3 style={{ margin: '0 0 8px', fontSize: 19, color: 'var(--slate-900)' }}>
                Super Admin Suspended Your Account
              </h3>
              <p style={{ margin: '0 0 16px', fontSize: 13.5, lineHeight: 1.5, color: 'var(--slate-700)' }}>
                Super Admin has suspended your workspace{suspendedModal.tenant_name ? ` (${suspendedModal.tenant_name})` : ''}. Please contact the administrator using the message box below.
              </p>

              {appealSent ? (
                <div className="alert alert-success" style={{ marginBottom: 0 }}>
                  <strong>Message delivered!</strong> Your message has been sent directly to the Boltoni Super Admin Dashboard. The administrator will review and respond shortly.
                </div>
              ) : (
                <form onSubmit={handleSendAppeal} style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
                  <div>
                    <label className="label">Your Email</label>
                    <input className="input" value={suspendedModal.email} disabled />
                  </div>
                  <div>
                    <label className="label">Message to Super Admin</label>
                    <textarea
                      className="input"
                      rows={4}
                      required
                      placeholder="Explain your request or ask the Super Admin to reactivate your account..."
                      value={appealText}
                      onChange={(e) => setAppealText(e.target.value)}
                      style={{ resize: 'vertical' }}
                    />
                  </div>
                  <div style={{ display: 'flex', gap: 8, justifyContent: 'flex-end' }}>
                    <button type="button" className="btn btn-outline" onClick={() => setSuspendedModal(null)}>Cancel</button>
                    <button type="submit" className="btn btn-teal" disabled={appealSending}>
                      {appealSending ? 'Sending...' : 'Send Message to Super Admin'}
                    </button>
                  </div>
                </form>
              )}
            </div>
          </div>
        )}
      </div>
    );
  }

  const enabledApps = (workspaceApps.data?.apps ?? []).filter((a) => a.slug !== 'platform-core');
  const ActiveProductComponent = enabledApps.some((a) => a.slug === activeView) ? appRegistry[activeView] : undefined;
  const currency = workspaceCtx.data?.tenant.currency ?? 'USD';
  const kpis = dashboardQuery.data?.kpis;
  const allModules150 = modules150Query.data?.modules ?? [];
  const activeModules = allModules150.filter((m) => m.installed);
  const activeModulesCount = activeModules.length;
  const scopedModules = modScope === 'active' ? activeModules : allModules150;
  const families = Array.from(new Set(scopedModules.map((m) => m.family)));
  const filteredModules = scopedModules.filter((m) => {
    const matchFam = modFamily === 'ALL' || m.family === modFamily;
    const q = modSearch.trim().toLowerCase();
    const matchQ = !q || m.num.includes(q) || m.name.toLowerCase().includes(q) || m.scope.toLowerCase().includes(q) || m.app_slug.includes(q);
    return matchFam && matchQ;
  });
  const effectivePageSize = Math.max(1, modPageSize);
  const modTotalPages = Math.max(1, Math.ceil(filteredModules.length / effectivePageSize));
  const safeModPage = Math.min(modPage, modTotalPages);
  const modStartIdx = (safeModPage - 1) * effectivePageSize;
  const paginatedModules = filteredModules.slice(modStartIdx, modStartIdx + effectivePageSize);

  const cmdMatches = activeModules
    .filter((m) => !cmdQuery.trim() || `${m.num} ${m.name} ${m.scope} ${m.app_slug}`.toLowerCase().includes(cmdQuery.toLowerCase()))
    .slice(0, 10);

  return (
    <div className="app-shell">
      <div className={`sidebar-backdrop ${mobileNavOpen ? 'open' : ''}`} onClick={() => setMobileNavOpen(false)} />
      <aside className={`sidebar ${mobileNavOpen ? 'open' : ''}`}>
        <div className="brand">
          <div style={{ display: 'flex', alignItems: 'center', gap: 8, width: '100%' }}>
            <div className="brand-logo-box" style={{ flex: 1 }}>
              <img
                src={brand?.logo_url || 'https://boltoni.com/images/logo/boltonilogo-01.svg'}
                alt={brand?.brand_name || 'Boltoni ERP Marketplace'}
                style={{ height: 32, maxWidth: '100%', objectFit: 'contain' }}
              />
            </div>
            <button type="button" className="sidebar-close-btn" aria-label="Close navigation menu" onClick={() => setMobileNavOpen(false)}>
              <X size={16} />
            </button>
          </div>
          <div style={{ paddingLeft: 2 }}>
            <div className="brand-eyebrow">{brand?.brand_name || 'Boltoni ERP'}</div>
            <div className="brand-title">{brand?.brand_subtitle || 'ERP Marketplace'}</div>
          </div>
        </div>

        <div className="nav-section-label">Command Center</div>
        <button className={`nav-btn ${activeView === 'dashboard' ? 'active' : ''}`} onClick={() => setActiveView('dashboard')}>
          <span className="nav-btn-left"><LayoutDashboard size={16} /> Executive Dashboard</span>
        </button>
        <button className={`nav-btn ${activeView === 'modules-150' ? 'active' : ''}`} onClick={() => setActiveView('modules-150')}>
          <span className="nav-btn-left"><Grid size={16} /> Active Sub-Modules</span>
          <span className="nav-pill">{activeModulesCount}</span>
        </button>

        {pinnedApps.length > 0 && enabledApps.some((a) => pinnedApps.includes(a.slug)) && (
          <>
            <div className="nav-section-label">★ Pinned Favorites</div>
            {enabledApps
              .filter((app) => pinnedApps.includes(app.slug))
              .map((app) => (
                <button key={`pin-${app.slug}`} className={`nav-btn ${activeView === app.slug ? 'active' : ''}`} onClick={() => setActiveView(app.slug)}>
                  <span className="nav-btn-left">{appIcon(app.slug)} {app.name}</span>
                </button>
              ))}
          </>
        )}

        <div className="nav-section-label">Business Applications</div>
        {enabledApps.length === 0 ? (
          <div style={{ fontSize: 12, color: '#64748b', padding: '6px 10px' }}>
            Activate modules from Dashboard or Marketplace.
          </div>
        ) : (
          [...enabledApps]
            .sort((a, b) => a.name.localeCompare(b.name))
            .map((app) => (
              <button key={app.slug} className={`nav-btn ${activeView === app.slug ? 'active' : ''}`} onClick={() => setActiveView(app.slug)}>
                <span className="nav-btn-left">{appIcon(app.slug)} {app.name}</span>
              </button>
            ))
        )}

        <div className="nav-section-label">Governance & Platform</div>
        {user.is_super_admin && (
          <button className={`nav-btn ${activeView === 'super-admin' ? 'active' : ''}`} onClick={() => setActiveView('super-admin')}>
            <span className="nav-btn-left"><Crown size={16} color={activeView === 'super-admin' ? '#ffffff' : '#ff4d4d'} /> Super Admin Control</span>
            <span className="nav-pill">OWNER</span>
          </button>
        )}
        {(user.is_developer || user.is_super_admin) && (
          <button className={`nav-btn ${activeView === 'developer-portal' ? 'active' : ''}`} onClick={() => setActiveView('developer-portal')}>
            <span className="nav-btn-left"><Terminal size={16} color={activeView === 'developer-portal' ? '#ffffff' : '#60a5fa'} /> Developer Console</span>
            <span className="nav-pill">DEV</span>
          </button>
        )}
        <button className={`nav-btn ${activeView === 'organization' ? 'active' : ''}`} onClick={() => setActiveView('organization')}>
          <span className="nav-btn-left"><Building2 size={16} /> Org & Access (RBAC)</span>
        </button>
        <button className={`nav-btn ${activeView === 'marketplace' ? 'active' : ''}`} onClick={() => setActiveView('marketplace')}>
          <span className="nav-btn-left"><Store size={16} /> App Marketplace</span>
        </button>
        <button className={`nav-btn ${activeView === 'audit' ? 'active' : ''}`} onClick={() => setActiveView('audit')}>
          <span className="nav-btn-left"><ShieldCheck size={16} /> Security Audit Trail</span>
        </button>

        <div style={{ marginTop: 'auto', paddingTop: 14, borderTop: '1px solid rgba(255,255,255,0.08)' }}>
          <div style={{ fontSize: 12, color: '#94a3b8', marginBottom: 6, paddingLeft: 6 }}>
            <div style={{ color: '#fff', fontWeight: 600 }}>{user.name}</div>
            <div>{user.email}</div>
          </div>
          <button className="nav-btn" onClick={handleLogout}>
            <span className="nav-btn-left"><LogOut size={16} /> Sign Out</span>
          </button>
        </div>
      </aside>

      <div className="main-area">
        <header className="topbar">
          <div className="topbar-left" style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
            <button type="button" className="mobile-menu-btn" aria-label="Open navigation menu" onClick={() => setMobileNavOpen(true)}>
              <Menu size={18} />
            </button>
            <button className="search-trigger" onClick={() => setCmdOpen(true)}>
              <span style={{ display: 'flex', alignItems: 'center', gap: 8, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                <Search size={14} style={{ flexShrink: 0 }} /> Search {allModules150.length || 600} ERP modules...
              </span>
              <span className="kbd">Ctrl K</span>
            </button>
          </div>

          <div className="topbar-controls">
            {deferredInstallPrompt && !isPwaInstalled && (
              <button type="button" className="btn btn-primary" onClick={handleInstallPwa} title="Install Boltoni ERP as a standalone app">
                <Download size={14} /> <span className="hide-mobile">Install App</span>
              </button>
            )}
            <div style={{ position: 'relative' }}>
              <button className="btn btn-teal" onClick={() => setQuickCreateOpen((v) => !v)}>
                + Quick Create
              </button>
              {quickCreateOpen && (
                <div
                  style={{
                    position: 'absolute', right: 0, top: '115%', width: 220, background: darkMode ? '#131620' : '#ffffff',
                    border: '1px solid var(--slate-200)', borderRadius: 10, padding: 6, boxShadow: '0 12px 32px rgba(0,0,0,0.18)', zIndex: 50,
                  }}
                >
                  {[
                    { label: 'New AR/AP Invoice', view: 'accounting' },
                    { label: 'New CRM Deal', view: 'crm' },
                    { label: 'New Employee / Payroll', view: 'hrms' },
                    { label: 'New Purchase Order', view: 'inventory' },
                    { label: 'New Retail POS Sale', view: 'verticals' },
                    { label: 'Ask AI ERP Assistant', view: 'automation' },
                  ].map((item) => (
                    <button
                      key={item.label}
                      className="nav-btn"
                      style={{ color: darkMode ? '#e5e7eb' : '#0f131a', padding: '7px 10px', fontSize: 12.5 }}
                      onClick={() => { setQuickCreateOpen(false); setActiveView(item.view); }}
                    >
                      {item.label}
                    </button>
                  ))}
                </div>
              )}
            </div>
            <button className="btn btn-outline" onClick={() => dispatchOutbox.mutate()} disabled={dispatchOutbox.isPending} title="Sync Outbox Event Bus">
              <Zap size={14} color="var(--brand-red)" /> <span className="hide-mobile">Sync Bus</span>
            </button>
            <button className="btn btn-outline bell-btn" title="Notifications & Live ERP Alerts" onClick={() => setNotifOpen(true)}>
              <Bell size={15} />
              {(notificationsQuery.data?.unread_count ?? 0) > 0 && (
                <>
                  <span
                    className={`badge ${(notificationsQuery.data?.counts.critical ?? 0) > 0 ? 'badge-danger' : 'badge-active'}`}
                    style={{ padding: '1px 6px' }}
                  >
                    {notificationsQuery.data?.unread_count}
                  </span>
                  {((notificationsQuery.data?.counts.critical ?? 0) > 0 || (notificationsQuery.data?.counts.warning ?? 0) > 0) && (
                    <span className="bell-pulse-dot" />
                  )}
                </>
              )}
            </button>
            <button className="btn btn-outline" title="Toggle Dark / Light Theme" onClick={() => setDarkMode((d) => !d)}>
              {darkMode ? <Sun size={15} /> : <Moon size={15} />}
            </button>
            {tenants.length > 1 && (
              <select className="select" style={{ width: 'auto' }} value={activeTenantId ?? ''} onChange={(e) => handleTenantSwitch(Number(e.target.value))}>
                {tenants.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
              </select>
            )}
            {workspaceCtx.data && workspaceCtx.data.companies.length > 0 && (
              <select className="select" style={{ width: 'auto' }} value={resolvedCompanyId ?? ''} onChange={(e) => setActiveCompanyId(Number(e.target.value))}>
                {workspaceCtx.data.companies.map((c) => <option key={c.id} value={c.id}>{c.code} — {c.name}</option>)}
              </select>
            )}
          </div>
          {scrollPct > 0 && <div className="scroll-progress-bar" style={{ width: `${scrollPct}%` }} />}
        </header>

        <main className="content">
          {(workspaceCtx.data?.announcements ?? []).map((ann) => (
            <div key={ann.id} className={`alert ${ann.severity === 'critical' ? 'alert-error' : 'alert-success'}`} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 10 }}>
              <span><strong>[{ann.title}]</strong> {ann.message}</span>
              <span className="badge badge-brand">Platform Broadcast</span>
            </div>
          ))}
          {notice && (
            <div className={`alert ${notice.startsWith('Error:') ? 'alert-error' : 'alert-success'}`} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <span>{notice}</span>
              <button className="btn btn-outline" style={{ padding: '2px 8px' }} onClick={() => setNotice(null)}>Dismiss</button>
            </div>
          )}

          {activeView === 'super-admin' && user.is_super_admin && (
            <SuperAdminConsole
              currentUserId={user.id}
              onEnterTenant={(t) => {
                setTenants((prev) => (prev.some((x) => x.id === t.id) ? prev : [...prev, t]));
                handleTenantSwitch(t.id);
                setNotice(`Audited Super Admin support session opened for '${t.name}'.`);
              }}
            />
          )}

          {activeView === 'developer-portal' && (user.is_developer || user.is_super_admin) && (
            <DeveloperConsole tenantId={activeTenantId} companyId={resolvedCompanyId} />
          )}

          {activeView === 'dashboard' && (
            <div>
              <div className="card-header" style={{ marginBottom: 20 }}>
                <div>
                  <h1 style={{ margin: 0, fontSize: 22, color: 'var(--navy-900)' }}>
                    {workspaceCtx.data?.tenant.name ?? 'Enterprise'} Command Center
                  </h1>
                  <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
                    Real-time financial, commercial, workforce, and operational telemetry across your active ERP suite.
                  </p>
                </div>
                <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
                  <button className="btn btn-outline" onClick={() => seedDemo.mutate()} disabled={seedDemo.isPending}>
                    <Database size={14} /> {seedDemo.isPending ? 'Loading Demo Data...' : 'Load Sample Enterprise Data'}
                  </button>
                  {enabledApps.length < 36 && (
                    <button className="btn btn-teal" onClick={() => installAllSuite.mutate()} disabled={installAllSuite.isPending}>
                      <Zap size={15} /> {installAllSuite.isPending ? 'Provisioning Full Suite...' : 'Activate Full ERP Suite (All 36 Apps)'}
                    </button>
                  )}
                </div>
              </div>

              {kpis && (
                <>
                  <div className="kpi-grid">
                    <div className="kpi-card">
                      <div className="kpi-label">Total Ledger Revenue <Wallet size={15} color="var(--teal-600)" /></div>
                      <div className="kpi-value">{currency} {kpis.finance.total_revenue.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
                      <div className="kpi-sub">Expenses: {currency} {kpis.finance.total_expenses.toFixed(2)} • {kpis.finance.journals_count} posted journals</div>
                    </div>
                    <div className="kpi-card navy">
                      <div className="kpi-label">CRM Sales Pipeline <TrendingUp size={15} color="var(--navy-900)" /></div>
                      <div className="kpi-value">{currency} {kpis.crm.pipeline_value.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
                      <div className="kpi-sub">Won: {currency} {kpis.crm.won_value.toFixed(2)} • {kpis.crm.deals_count} deals / {kpis.crm.contacts_count} contacts</div>
                    </div>
                    <div className="kpi-card indigo">
                      <div className="kpi-label">Open AR / AP <Activity size={15} color="var(--indigo-600)" /></div>
                      <div className="kpi-value">{currency} {kpis.finance.open_receivables.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
                      <div className="kpi-sub">Open Payables (AP): {currency} {kpis.finance.open_payables.toFixed(2)}</div>
                    </div>
                    <div className="kpi-card amber">
                      <div className="kpi-label">Workforce & Operations <Factory size={15} color="#d97706" /></div>
                      <div className="kpi-value">{kpis.hrms.employees_count} Staff • {kpis.operations.inventory_skus} SKUs</div>
                      <div className="kpi-sub">{kpis.operations.active_work_orders} WOs • {kpis.operations.active_projects} Projects • {kpis.operations.open_tickets} Open Tickets</div>
                    </div>
                  </div>

                  <div className="grid-2">
                    <div className="card">
                      <div className="card-header">
                        <h3 className="card-title">Financial & Commercial Analytics</h3>
                        <span className="badge badge-active">Live GL</span>
                      </div>
                      {(() => {
                        const rev = Math.max(0, kpis.finance.total_revenue);
                        const exp = Math.max(0, kpis.finance.total_expenses);
                        const net = Math.max(0, rev - exp);
                        const pipe = Math.max(0, kpis.crm.pipeline_value);
                        const maxVal = Math.max(rev, exp, pipe, 1);
                        const bars = [
                          { label: 'Revenue', val: rev, color: '#e00000' },
                          { label: 'Expenses', val: exp, color: '#f59e0b' },
                          { label: 'Net Income', val: net, color: '#11131a' },
                          { label: 'CRM Pipeline', val: pipe, color: '#4f46e5' },
                        ];
                        return (
                          <svg viewBox="0 0 420 155" style={{ width: '100%', height: 155, marginBottom: 12 }}>
                            {bars.map((b, i) => {
                              const h = Math.max(6, Math.round((b.val / maxVal) * 105));
                              const x = 22 + i * 100;
                              const y = 122 - h;
                              return (
                                <g key={b.label}>
                                  <rect x={x} y={y} width={64} height={h} rx={6} fill={b.color} />
                                  <text x={x + 32} y={y - 6} textAnchor="middle" fontSize="10" fontWeight="700" fill="currentColor">
                                    ${b.val >= 1000 ? `${(b.val / 1000).toFixed(1)}k` : b.val.toFixed(0)}
                                  </text>
                                  <text x={x + 32} y={142} textAnchor="middle" fontSize="11" fill="#64748b">
                                    {b.label}
                                  </text>
                                </g>
                              );
                            })}
                          </svg>
                        );
                      })()}
                      <div style={{ display: 'flex', justifyContent: 'space-between', paddingTop: 10, borderTop: '1px solid var(--slate-200)', fontSize: 13 }}>
                        <span>POS Retail Sales Total</span>
                        <strong>{currency} {kpis.operations.pos_sales_total.toFixed(2)}</strong>
                      </div>
                      <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, marginTop: 6 }}>
                        <span>Transactional Outbox Bus</span>
                        <span><strong>{kpis.published_outbox}</strong> published • <strong>{kpis.pending_outbox}</strong> pending</span>
                      </div>
                    </div>

                    <div className="card">
                      <div className="card-header">
                        <h3 className="card-title">Recent Security & Transaction Audit</h3>
                        <button className="btn btn-outline" onClick={() => setActiveView('audit')}>View Full Log</button>
                      </div>
                      <table className="table">
                        <thead><tr><th>Action</th><th>Resource</th><th>Outcome</th></tr></thead>
                        <tbody>
                          {(dashboardQuery.data?.recent_activity ?? []).map((ev) => (
                            <tr key={ev.id}>
                              <td><code>{ev.action}</code></td>
                              <td>{ev.resource_type ? `${ev.resource_type}#${ev.resource_id}` : '—'}</td>
                              <td><span className={`badge ${ev.outcome === 'allowed' ? 'badge-active' : 'badge-danger'}`}>{ev.outcome}</span></td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </>
              )}
            </div>
          )}

          {activeView === 'modules-150' && (
            <div>
              <div className="card-header">
                <div>
                  <h2 className="card-title">
                    {modScope === 'active' ? `Active ERP Sub-Modules (${activeModulesCount})` : `Master ${allModules150.length || 600}-Module ERP Catalogue`}
                  </h2>
                  <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
                    Only Platform Core sub-modules are active by default. Install apps from the Marketplace to automatically unlock their supporting sub-modules.
                  </p>
                </div>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <button
                    className={`btn ${modScope === 'active' ? 'btn-teal' : 'btn-outline'}`}
                    style={{ padding: '6px 12px', fontSize: 12 }}
                    onClick={() => { setModScope('active'); setModFamily('ALL'); setModPage(1); }}
                  >
                    Active Only ({activeModulesCount})
                  </button>
                  <button
                    className={`btn ${modScope === 'all' ? 'btn-teal' : 'btn-outline'}`}
                    style={{ padding: '6px 12px', fontSize: 12 }}
                    onClick={() => { setModScope('all'); setModFamily('ALL'); setModPage(1); }}
                  >
                    All Catalogue ({allModules150.length || 600})
                  </button>
                </div>
              </div>

              <div className="card" style={{ display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' }}>
                <input
                  className="input"
                  style={{ flex: '1 1 240px' }}
                  placeholder={`Search by #001–#${allModules150.length || 600}, module name, or capability...`}
                  value={modSearch}
                  onChange={(e) => { setModSearch(e.target.value); setModPage(1); }}
                />
                <select className="select" style={{ width: 'auto', minWidth: 220 }} value={modFamily} onChange={(e) => { setModFamily(e.target.value); setModPage(1); }}>
                  <option value="ALL">All {families.length} Product Families ({scopedModules.length})</option>
                  {families.map((f) => <option key={f} value={f}>{f}</option>)}
                </select>
                <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                  <span style={{ fontSize: 12, color: 'var(--slate-500)', whiteSpace: 'nowrap' }}>Per page:</span>
                  <select
                    className="select"
                    style={{ width: 'auto', minWidth: 110 }}
                    value={modPageMode}
                    onChange={(e) => {
                      const val = e.target.value as '25' | '50' | '100' | '200' | 'custom';
                      setModPageMode(val);
                      if (val !== 'custom') {
                        setModPageSize(Number(val));
                        setCustomPageInput(val);
                        setModPage(1);
                      }
                    }}
                  >
                    <option value="25">25 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                    <option value="200">200 / page</option>
                    <option value="custom">Custom...</option>
                  </select>
                  {modPageMode === 'custom' && (
                    <input
                      className="input"
                      type="number"
                      min={1}
                      max={600}
                      style={{ width: 82 }}
                      placeholder="Rows"
                      value={customPageInput}
                      onChange={(e) => {
                        setCustomPageInput(e.target.value);
                        const parsed = parseInt(e.target.value, 10);
                        if (!Number.isNaN(parsed) && parsed >= 1) {
                          setModPageSize(Math.min(600, parsed));
                          setModPage(1);
                        }
                      }}
                    />
                  )}
                </div>
              </div>

              <div className="card" style={{ padding: 0, overflow: 'hidden' }}>
                <table className="table">
                  <thead>
                    <tr><th>#</th><th>Module</th><th>Product Family</th><th>Functional Scope</th><th>Package</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    {paginatedModules.map((m) => (
                      <tr key={m.num} style={{ opacity: m.installed ? 1 : 0.72 }}>
                        <td><code>#{m.num}</code></td>
                        <td><strong>{m.name}</strong></td>
                        <td style={{ fontSize: 12, color: 'var(--slate-500)' }}>{m.family}</td>
                        <td style={{ fontSize: 12.5 }}>{m.scope}</td>
                        <td><span className={`badge ${m.installed ? 'badge-active' : 'badge-muted'}`}>{m.app_slug}</span></td>
                        <td>
                          {m.installed ? (
                            <button className="btn btn-teal" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => openSpecificModule(m.num)}>
                              Open Module →
                            </button>
                          ) : (
                            <button
                              className="btn btn-outline"
                              style={{ padding: '4px 10px', fontSize: 12 }}
                              onClick={() => appAction.mutate({ slug: m.app_slug, action: 'install' })}
                              disabled={appAction.isPending}
                              title={`Install ${m.app_slug} to unlock this sub-module`}
                            >
                              🔒 Install {m.app_slug}
                            </button>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <div
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    flexWrap: 'wrap',
                    gap: 10,
                    padding: '12px 16px',
                    borderTop: '1px solid var(--slate-200)',
                    background: 'var(--slate-50)',
                  }}
                >
                  <span style={{ fontSize: 12.5, color: 'var(--slate-600)' }}>
                    Showing <strong>{filteredModules.length === 0 ? 0 : modStartIdx + 1}–{Math.min(modStartIdx + effectivePageSize, filteredModules.length)}</strong> of <strong>{filteredModules.length}</strong> sub-modules (Page {safeModPage} of {modTotalPages})
                  </span>
                  <div style={{ display: 'flex', gap: 6, alignItems: 'center', flexWrap: 'wrap' }}>
                    <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} disabled={safeModPage <= 1} onClick={() => setModPage(1)}>« First</button>
                    <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} disabled={safeModPage <= 1} onClick={() => setModPage((p) => Math.max(1, p - 1))}>‹ Prev</button>
                    {Array.from({ length: modTotalPages }, (_, i) => i + 1)
                      .filter((p) => p === 1 || p === modTotalPages || Math.abs(p - safeModPage) <= 2)
                      .map((p) => (
                        <button
                          key={p}
                          className={`btn ${p === safeModPage ? 'btn-teal' : 'btn-outline'}`}
                          style={{ padding: '4px 10px', fontSize: 12, minWidth: 32 }}
                          onClick={() => setModPage(p)}
                        >
                          {p}
                        </button>
                      ))}
                    <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} disabled={safeModPage >= modTotalPages} onClick={() => setModPage((p) => Math.min(modTotalPages, p + 1))}>Next ›</button>
                    <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} disabled={safeModPage >= modTotalPages} onClick={() => setModPage(modTotalPages)}>Last »</button>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeView === 'organization' && (
            <div>
              <h2 className="card-title" style={{ marginBottom: 16 }}>Organization Structure & RBAC Administration</h2>
              <div className="grid-2">
                <div className="card">
                  <h3 className="card-title" style={{ marginBottom: 12 }}>Branches (Company Scoped)</h3>
                  <form onSubmit={(e) => { e.preventDefault(); createBranch.mutate(); }} style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
                    <input className="input" placeholder="Code (e.g. NYC)" value={branchCode} onChange={(e) => setBranchCode(e.target.value)} required />
                    <input className="input" placeholder="Branch Name" value={branchName} onChange={(e) => setBranchName(e.target.value)} required />
                    <button className="btn btn-teal" type="submit">Add</button>
                  </form>
                  <table className="table">
                    <thead><tr><th>Code</th><th>Name</th><th>Status</th></tr></thead>
                    <tbody>
                      {(orgQuery.data?.branches ?? []).map((b) => (
                        <tr key={b.id}><td><strong>{b.code}</strong></td><td>{b.name}</td><td><span className="badge badge-active">{b.status}</span></td></tr>
                      ))}
                    </tbody>
                  </table>
                </div>

                <div className="card">
                  <h3 className="card-title" style={{ marginBottom: 12 }}>Departments & Cost Centres</h3>
                  <form onSubmit={(e) => { e.preventDefault(); createDept.mutate(); }} style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
                    <input className="input" placeholder="Code (e.g. ENG)" value={deptCode} onChange={(e) => setDeptCode(e.target.value)} required />
                    <input className="input" placeholder="Department Name" value={deptName} onChange={(e) => setDeptName(e.target.value)} required />
                    <button className="btn btn-primary" type="submit">Add</button>
                  </form>
                  <table className="table">
                    <thead><tr><th>Code</th><th>Name</th><th>Status</th></tr></thead>
                    <tbody>
                      {(orgQuery.data?.departments ?? []).map((d) => (
                        <tr key={d.id}><td><strong>{d.code}</strong></td><td>{d.name}</td><td><span className="badge badge-active">{d.status}</span></td></tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>

              <div className="card">
                <h3 className="card-title" style={{ marginBottom: 12 }}>Team Members & Workspace Invitations</h3>
                <form onSubmit={(e) => { e.preventDefault(); inviteMember.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
                  <input className="input" placeholder="Full Name" value={invName} onChange={(e) => setInvName(e.target.value)} required />
                  <input className="input" type="email" placeholder="teammate@company.com" value={invEmail} onChange={(e) => setInvEmail(e.target.value)} required />
                  <div style={{ display: 'flex', gap: 8 }}>
                    <input className="input" type="password" minLength={8} placeholder="Temp Password" value={invPass} onChange={(e) => setInvPass(e.target.value)} required />
                    <button className="btn btn-teal" type="submit">Invite</button>
                  </div>
                </form>
                <table className="table">
                  <thead><tr><th>Name</th><th>Email</th><th>Access</th><th>Status</th></tr></thead>
                  <tbody>
                    {(orgQuery.data?.members ?? []).map((m) => (
                      <tr key={m.id}>
                        <td><strong>{m.name}</strong></td>
                        <td>{m.email}</td>
                        <td><span className={`badge ${m.is_owner ? 'badge-active' : 'badge-muted'}`}>{m.is_owner ? 'Tenant Owner' : 'Member'}</span></td>
                        <td><span className="badge badge-active">{m.status}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <div className="card">
                <h3 className="card-title" style={{ marginBottom: 12 }}>RBAC Roles & Capabilities</h3>
                <table className="table">
                  <thead><tr><th>Role</th><th>Slug</th><th>Granted Permissions</th><th>Scope</th></tr></thead>
                  <tbody>
                    {(orgQuery.data?.roles ?? []).map((r) => (
                      <tr key={r.id}>
                        <td><strong>{r.name}</strong></td>
                        <td><code>{r.slug}</code></td>
                        <td>{r.permissions_count} capabilities</td>
                        <td><span className="badge badge-muted">{r.is_system ? 'System' : 'Custom'}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <div className="grid-3" style={{ marginTop: 16 }}>
                <div className="card">
                  <h3 className="card-title" style={{ marginBottom: 10 }}>Document Numbering Series</h3>
                  <form onSubmit={(e) => { e.preventDefault(); saveNumberSeries.mutate(); }} style={{ display: 'flex', gap: 6, marginBottom: 10 }}>
                    <input className="input" placeholder="Doc (e.g. INVOICE)" value={nsDocType} onChange={(e) => setNsDocType(e.target.value)} required />
                    <input className="input" style={{ width: 90 }} placeholder="Prefix" value={nsPrefix} onChange={(e) => setNsPrefix(e.target.value)} required />
                    <button className="btn btn-teal" type="submit">Save</button>
                  </form>
                  <table className="table">
                    <thead><tr><th>Doc Type</th><th>Next Preview</th><th>Cycle</th></tr></thead>
                    <tbody>
                      {(orgQuery.data?.number_series ?? []).map((ns) => (
                        <tr key={ns.id}>
                          <td><strong>{ns.doc_type}</strong></td>
                          <td><code>{ns.prefix}{String(ns.next_number).padStart(ns.padding, '0')}</code></td>
                          <td><span className="badge badge-muted">{ns.reset_cycle}</span></td>
                        </tr>
                      ))}
                      {(orgQuery.data?.number_series ?? []).length === 0 && (
                        <tr><td colSpan={3} style={{ fontSize: 12, color: 'var(--slate-500)' }}>Configure custom prefixes used across all ERPs.</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>

                <div className="card">
                  <h3 className="card-title" style={{ marginBottom: 10 }}>Multi-Currency FX Rates</h3>
                  <form onSubmit={(e) => { e.preventDefault(); saveFxRate.mutate(); }} style={{ display: 'flex', gap: 6, marginBottom: 10 }}>
                    <input className="input" style={{ width: 75 }} maxLength={3} placeholder="EUR" value={fxQuote} onChange={(e) => setFxQuote(e.target.value.toUpperCase())} required />
                    <input className="input" type="number" step="0.0001" placeholder="Rate" value={fxRate} onChange={(e) => setFxRate(e.target.value)} required />
                    <button className="btn btn-primary" type="submit">Add</button>
                  </form>
                  <table className="table">
                    <thead><tr><th>Pair</th><th>Rate</th><th>Effective</th></tr></thead>
                    <tbody>
                      {(orgQuery.data?.fx_rates ?? []).map((fx) => (
                        <tr key={fx.id}>
                          <td><strong>{fx.base_currency}/{fx.quote_currency}</strong></td>
                          <td><code>{Number(fx.rate).toFixed(4)}</code></td>
                          <td style={{ fontSize: 12 }}>{fx.effective_date}</td>
                        </tr>
                      ))}
                      {(orgQuery.data?.fx_rates ?? []).length === 0 && (
                        <tr><td colSpan={3} style={{ fontSize: 12, color: 'var(--slate-500)' }}>No FX rates configured yet.</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>

                <div className="card">
                  <h3 className="card-title" style={{ marginBottom: 10 }}>Fiscal Period Locks</h3>
                  <form onSubmit={(e) => { e.preventDefault(); saveFiscalPeriod.mutate(); }} style={{ display: 'grid', gap: 6, marginBottom: 10 }}>
                    <div style={{ display: 'flex', gap: 6 }}>
                      <input className="input" placeholder="FY2026-Q1" value={fpCode} onChange={(e) => setFpCode(e.target.value)} required />
                      <button className="btn btn-teal" type="submit">Add</button>
                    </div>
                    <div style={{ display: 'flex', gap: 6 }}>
                      <input className="input" type="date" value={fpStart} onChange={(e) => setFpStart(e.target.value)} required />
                      <input className="input" type="date" value={fpEnd} onChange={(e) => setFpEnd(e.target.value)} required />
                    </div>
                  </form>
                  <table className="table">
                    <thead><tr><th>Period</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                      {(orgQuery.data?.fiscal_periods ?? []).map((fp) => (
                        <tr key={fp.id}>
                          <td><strong>{fp.period_code}</strong></td>
                          <td><span className={`badge ${fp.status === 'open' ? 'badge-active' : 'badge-danger'}`}>{fp.status}</span></td>
                          <td>
                            <button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => toggleFiscalPeriod.mutate(fp.id)}>
                              {fp.status === 'open' ? 'Lock' : 'Re-Open'}
                            </button>
                          </td>
                        </tr>
                      ))}
                      {(orgQuery.data?.fiscal_periods ?? []).length === 0 && (
                        <tr><td colSpan={3} style={{ fontSize: 12, color: 'var(--slate-500)' }}>No fiscal periods defined yet.</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>

              {activeTenantId && resolvedCompanyId && (
                <PlatformCoreHub
                  tenantId={activeTenantId}
                  companyId={resolvedCompanyId}
                  coreModules={allModules150.filter((m) => m.app_slug === 'platform-core')}
                  onOpenModule={openSpecificModule}
                />
              )}
            </div>
          )}

          {activeView === 'marketplace' && (
            <div>
              <div className="card-header">
                <div>
                  <h2 className="card-title">Boltoni ERP Marketplace</h2>
                  <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
                    Manage tenant entitlements and activate verified first-party packages without code deployments.
                  </p>
                </div>
                <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
                  <button className="btn btn-teal" onClick={() => installAllSuite.mutate()} disabled={installAllSuite.isPending || bulkUninstallApps.isPending}>
                    {installAllSuite.isPending ? 'Activating...' : 'Activate All Apps'}
                  </button>
                  <button
                    className="btn btn-danger"
                    disabled={bulkUninstallApps.isPending || installAllSuite.isPending || enabledApps.length === 0}
                    onClick={() => {
                      if (window.confirm('Uninstall ALL installed applications? Platform Core remains active and all tenant data is safely preserved.')) {
                        bulkUninstallApps.mutate({ all: true });
                      }
                    }}
                  >
                    {bulkUninstallApps.isPending ? 'Uninstalling...' : 'Uninstall All Apps'}
                  </button>
                </div>
              </div>
              <div className="card" style={{ display: 'flex', gap: 10, flexWrap: 'wrap', padding: '14px 16px' }}>
                <input
                  className="input"
                  style={{ flex: '1 1 260px' }}
                  placeholder="Search Boltoni Marketplace apps (e.g. Accounting, POS, AI, Logistics)..."
                  value={mktSearch}
                  onChange={(e) => setMktSearch(e.target.value)}
                />
                <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                  {[
                    { id: 'ALL', label: 'All Apps' },
                    { id: 'finance', label: 'Finance' },
                    { id: 'sales', label: 'Sales & POS' },
                    { id: 'hr', label: 'HR & Talent' },
                    { id: 'ops', label: 'Supply Chain & Ops' },
                    { id: 'enterprise', label: 'Enterprise & AI' },
                  ].map((cat) => (
                    <button
                      key={cat.id}
                      className={`btn ${mktCategory === cat.id ? 'btn-teal' : 'btn-outline'}`}
                      style={{ padding: '6px 12px', fontSize: 12 }}
                      onClick={() => setMktCategory(cat.id)}
                    >
                      {cat.label}
                    </button>
                  ))}
                </div>
              </div>
              {(() => {
                const catMap: Record<string, string[]> = {
                  finance: ['accounting', 'treasury', 'billing'],
                  sales: ['crm', 'ecommerce', 'verticals', 'marketing', 'support', 'agency'],
                  hr: ['hrms', 'recruitment', 'knowledge', 'travel'],
                  ops: ['inventory', 'manufacturing', 'logistics', 'facility', 'ehs', 'procurement', 'fieldservice', 'qms', 'iot', 'maintenance', 'plm', 'construction', 'subcontract', 'printing', 'healthcare', 'hospitality', 'realestate'],
                  enterprise: ['projects', 'assets', 'dms', 'automation', 'legal', 'itsm', 'risk', 'itstudio', 'consultancy', 'education', 'platform-core'],
                };
                const q = mktSearch.trim().toLowerCase();
                const filtered = (marketplaceApps.data?.apps ?? []).filter((app) => {
                  const matchCat = mktCategory === 'ALL' || (catMap[mktCategory] ?? []).includes(app.slug);
                  const matchQ = !q || app.name.toLowerCase().includes(q) || app.description.toLowerCase().includes(q) || app.slug.includes(q);
                  return matchCat && matchQ;
                });
                const coreApp = filtered.find((a) => a.slug === 'platform-core');
                const otherApps = filtered
                  .filter((a) => a.slug !== 'platform-core')
                  .sort((a, b) => a.name.localeCompare(b.name));

                return (
                  <>
                    {coreApp && (
                      <div
                        className="card"
                        style={{
                          borderLeft: '4px solid var(--brand-red)',
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          flexWrap: 'wrap',
                          gap: 14,
                          marginBottom: 18,
                        }}
                      >
                        <div style={{ flex: '1 1 420px' }}>
                          <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap', marginBottom: 4 }}>
                            <span className="badge badge-brand">📌 PINNED FOUNDATION</span>
                            <strong style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 15.5 }}>
                              {appIcon(coreApp.slug)} {coreApp.name}
                            </strong>
                            <span className="badge badge-active">{coreApp.installation_status}</span>
                          </div>
                          <div style={{ fontSize: 12, color: 'var(--slate-500)', marginBottom: 4 }}>
                            SKU: <code>{coreApp.sku}</code> • v{coreApp.latest_version} • Mandatory Platform Core
                          </div>
                          <p style={{ margin: 0, fontSize: 13, color: 'var(--slate-700)' }}>{coreApp.description}</p>
                        </div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                          <span className="badge badge-muted">Always Active</span>
                          <button className="btn btn-teal" style={{ padding: '5px 12px', fontSize: 12 }} onClick={() => setActiveView('organization')}>
                            Open Platform Core
                          </button>
                          <button className="btn btn-outline" style={{ padding: '5px 12px', fontSize: 12 }} onClick={() => setDetailApp(coreApp)}>
                            Read More ({allModules150.filter((m) => m.app_slug === coreApp.slug).length} Sub-Modules)
                          </button>
                        </div>
                      </div>
                    )}

                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10, flexWrap: 'wrap', gap: 8 }}>
                      <span style={{ fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.08em', color: 'var(--slate-500)' }}>
                        Installable Applications (A – Z • {otherApps.length})
                      </span>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
                        {(() => {
                          const removable = otherApps.filter((a) => a.installation_status === 'active' || a.installation_status === 'disabled');
                          if (removable.length === 0) return null;
                          return (
                            <>
                              <button
                                className="btn btn-outline"
                                style={{ padding: '4px 10px', fontSize: 11.5 }}
                                onClick={() =>
                                  setSelectedMktSlugs(
                                    selectedMktSlugs.length === removable.length ? [] : removable.map((a) => a.slug)
                                  )
                                }
                              >
                                {selectedMktSlugs.length === removable.length ? 'Clear Selection' : `Select Installed (${removable.length})`}
                              </button>
                              {selectedMktSlugs.length > 0 && (
                                <button
                                  className="btn btn-danger"
                                  style={{ padding: '4px 10px', fontSize: 11.5 }}
                                  disabled={bulkUninstallApps.isPending}
                                  onClick={() => {
                                    if (window.confirm(`Uninstall ${selectedMktSlugs.length} selected application(s)? Tenant data will be preserved.`)) {
                                      bulkUninstallApps.mutate({ slugs: selectedMktSlugs });
                                    }
                                  }}
                                >
                                  Bulk Uninstall Selected ({selectedMktSlugs.length})
                                </button>
                              )}
                            </>
                          );
                        })()}
                      </div>
                    </div>

                    <div className="grid-3">
                      {otherApps.map((app) => {
                        const subCount = allModules150.filter((m) => m.app_slug === app.slug).length;
                        const isRemovable = app.installation_status === 'active' || app.installation_status === 'disabled';
                        const isSelected = selectedMktSlugs.includes(app.slug);
                        return (
                        <div className="card" key={app.slug} style={{ display: 'flex', flexDirection: 'column', gap: 10, marginBottom: 0, borderColor: isSelected ? 'var(--brand-red)' : undefined }}>
                          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 8 }}>
                            <div style={{ display: 'flex', alignItems: 'flex-start', gap: 9, minWidth: 0 }}>
                              {isRemovable && (
                                <input
                                  type="checkbox"
                                  checked={isSelected}
                                  onChange={() =>
                                    setSelectedMktSlugs((prev) =>
                                      prev.includes(app.slug) ? prev.filter((s) => s !== app.slug) : [...prev, app.slug]
                                    )
                                  }
                                  title="Select for bulk uninstall"
                                  style={{ marginTop: 7, accentColor: '#e00000', cursor: 'pointer', flexShrink: 0 }}
                                />
                              )}
                              <span
                                style={{
                                  width: 30,
                                  height: 30,
                                  borderRadius: 8,
                                  background: 'var(--slate-100)',
                                  color: 'var(--slate-800)',
                                  display: 'inline-flex',
                                  alignItems: 'center',
                                  justifyContent: 'center',
                                  flexShrink: 0,
                                }}
                              >
                                {appIcon(app.slug)}
                              </span>
                              <strong style={{ fontSize: 14.5, lineHeight: 1.3, color: 'var(--slate-900)' }}>{app.name}</strong>
                            </div>
                            <span
                              className={`badge ${app.installation_status === 'active' ? 'badge-active' : app.installation_status === 'disabled' ? 'badge-warn' : 'badge-muted'}`}
                              style={{ flexShrink: 0, fontSize: 10.5 }}
                            >
                              {app.installation_status.replace('_', ' ')}
                            </span>
                          </div>
                          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                            <span style={{ fontSize: 11.5, color: 'var(--slate-500)' }}><code>{app.sku}</code> • v{app.latest_version}</span>
                            <span className="badge badge-brand" style={{ fontSize: 10.5 }}>{subCount} Sub-Modules</span>
                          </div>
                          <p style={{ margin: 0, fontSize: 12.5, lineHeight: 1.5, color: 'var(--slate-600)', flex: 1 }}>{app.description}</p>
                          <div
                            style={{
                              display: 'flex',
                              alignItems: 'center',
                              gap: 8,
                              marginTop: 'auto',
                              paddingTop: 10,
                              borderTop: '1px solid var(--slate-100)',
                            }}
                          >
                            {app.installation_status === 'active' ? (
                              <>
                                <button className="btn btn-teal" style={{ flex: 1, padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap', justifyContent: 'center' }} onClick={() => setActiveView(app.slug)}>Open</button>
                                <button className="btn btn-outline" style={{ padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap' }} onClick={() => appAction.mutate({ slug: app.slug, action: 'disable' })}>Disable</button>
                              </>
                            ) : app.installation_status === 'disabled' ? (
                              <>
                                <button className="btn btn-primary" style={{ flex: 1, padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap', justifyContent: 'center' }} onClick={() => appAction.mutate({ slug: app.slug, action: 'activate' })}>Re-Activate</button>
                                <button className="btn btn-danger" style={{ padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap' }} onClick={() => appAction.mutate({ slug: app.slug, action: 'uninstall' })}>Uninstall</button>
                              </>
                            ) : !app.entitled ? (
                              <button className="btn btn-outline" style={{ flex: 1, padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap', justifyContent: 'center' }} disabled={appAction.isPending} onClick={() => appAction.mutate({ slug: app.slug, action: 'entitle' })}>Add to Plan</button>
                            ) : (
                              <button className="btn btn-primary" style={{ flex: 1, padding: '7px 10px', fontSize: 12, whiteSpace: 'nowrap', justifyContent: 'center' }} disabled={appAction.isPending} onClick={() => appAction.mutate({ slug: app.slug, action: 'install' })}>Install</button>
                            )}
                            <button className="btn btn-outline" style={{ padding: '7px 11px', fontSize: 12, whiteSpace: 'nowrap' }} onClick={() => setDetailApp(app)}>
                              Read More
                            </button>
                          </div>
                        </div>
                        );
                      })}
                    </div>
                  </>
                );
              })()}
            </div>
          )}

          {activeView === 'audit' && activeTenantId && (
            <AuditSecurityCenter tenantId={activeTenantId} companyId={resolvedCompanyId} />
          )}

          {activeView === 'module-detail' && activeModuleNum && activeTenantId && resolvedCompanyId && (
            <ModuleWorkspace
              moduleNum={activeModuleNum}
              tenantId={activeTenantId}
              companyId={resolvedCompanyId}
              onBack={() => setActiveView('modules-150')}
              onOpenParentApp={(slug) => setActiveView(slug)}
            />
          )}

          {ActiveProductComponent && activeTenantId && resolvedCompanyId && (
            <div>
              {allModules150.filter((m) => m.app_slug === activeView).length > 0 && (
                <div className="card" style={{ padding: '12px 16px', marginBottom: 16 }}>
                  <div style={{ fontSize: 11.5, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.06em', color: 'var(--slate-500)', marginBottom: 8 }}>
                    All Included Sub-Modules ({allModules150.filter((m) => m.app_slug === activeView).length}) — Click any module to open its live workspace:
                  </div>
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                    {allModules150
                      .filter((m) => m.app_slug === activeView)
                      .map((m) => (
                        <button
                          key={m.num}
                          className="btn btn-outline"
                          style={{ padding: '4px 10px', fontSize: 12 }}
                          onClick={() => openSpecificModule(m.num)}
                        >
                          <code>#{m.num}</code> {m.name}
                        </button>
                      ))}
                  </div>
                </div>
              )}
              <PackageToolkit
                appSlug={activeView}
                tenantId={activeTenantId}
                companyId={resolvedCompanyId}
                isPinned={pinnedApps.includes(activeView)}
                onTogglePin={togglePinApp}
              />
              <ErrorBoundary>
                <Suspense fallback={<div className="card">Loading application module...</div>}>
                  <ActiveProductComponent
                    tenantId={activeTenantId}
                    companyId={resolvedCompanyId}
                    permissions={workspaceCtx.data?.permissions ?? []}
                  />
                </Suspense>
              </ErrorBoundary>
            </div>
          )}
        </main>
      </div>

      {notifOpen && (
        <div className="modal-backdrop" onClick={() => setNotifOpen(false)}>
          <div className="notif-drawer" onClick={(e) => e.stopPropagation()}>
            <div className="card-header" style={{ marginBottom: 10 }}>
              <div>
                <h3 className="card-title">Notifications & Live Alerts</h3>
                <div style={{ fontSize: 12, color: 'var(--slate-500)', marginTop: 2 }}>
                  {notificationsQuery.data?.counts.unread ?? 0} unread • {notificationsQuery.data?.counts.critical ?? 0} critical • {notificationsQuery.data?.counts.warning ?? 0} warnings
                </div>
              </div>
              <button className="btn btn-outline" style={{ padding: '4px 10px' }} onClick={() => setNotifOpen(false)}>Close</button>
            </div>

            <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginBottom: 12 }}>
              <button className="btn btn-teal" style={{ padding: '5px 10px', fontSize: 12 }} onClick={() => dispatchOutbox.mutate()}>
                <Zap size={13} /> Sync Bus
              </button>
              <button className="btn btn-outline" style={{ padding: '5px 10px', fontSize: 12 }} onClick={() => markAllNotifRead.mutate()}>
                Mark All Read
              </button>
              <button className="btn btn-outline" style={{ padding: '5px 10px', fontSize: 12 }} onClick={() => setNotifCompose((v) => !v)}>
                {notifCompose ? 'Cancel' : '+ Post Alert'}
              </button>
            </div>

            {notifCompose && (
              <form
                onSubmit={(e) => { e.preventDefault(); createNotif.mutate(); }}
                style={{ display: 'grid', gap: 8, padding: 12, borderRadius: 10, border: '1px solid var(--slate-200)', marginBottom: 12 }}
              >
                <input className="input" placeholder="Alert title..." value={newNotifTitle} onChange={(e) => setNewNotifTitle(e.target.value)} required />
                <input className="input" placeholder="Alert message..." value={newNotifMsg} onChange={(e) => setNewNotifMsg(e.target.value)} required />
                <div style={{ display: 'flex', gap: 8 }}>
                  <select className="select" value={newNotifSev} onChange={(e) => setNewNotifSev(e.target.value as 'info' | 'warning' | 'critical')}>
                    <option value="info">Info</option>
                    <option value="warning">Warning</option>
                    <option value="critical">Critical</option>
                  </select>
                  <button className="btn btn-teal" type="submit">Send</button>
                </div>
              </form>
            )}

            <div style={{ display: 'flex', gap: 6, marginBottom: 12 }}>
              {([
                { id: 'all', label: 'All' },
                { id: 'unread', label: 'Unread' },
                { id: 'alerts', label: 'Alerts' },
                { id: 'activity', label: 'Audit Log' },
              ] as const).map((t) => (
                <button
                  key={t.id}
                  className={`btn ${notifTab === t.id ? 'btn-primary' : 'btn-outline'}`}
                  style={{ padding: '4px 10px', fontSize: 11.5 }}
                  onClick={() => setNotifTab(t.id)}
                >
                  {t.label}
                </button>
              ))}
            </div>

            {notifTab === 'activity' ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {(dashboardQuery.data?.recent_activity ?? []).map((ev) => (
                  <div key={ev.id} className="notif-card sev-info">
                    <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 4 }}>
                      <code>{ev.action}</code>
                      <span className={`badge ${ev.outcome === 'allowed' ? 'badge-active' : 'badge-danger'}`}>{ev.outcome}</span>
                    </div>
                    <div style={{ color: 'var(--slate-500)', fontSize: 11.5 }}>
                      {ev.resource_type ? `${ev.resource_type}#${ev.resource_id} • ` : ''}{new Date(ev.occurred_at).toLocaleString()}
                    </div>
                  </div>
                ))}
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {(notificationsQuery.data?.notifications ?? [])
                  .filter((n) => {
                    if (notifTab === 'unread') return !n.is_read;
                    if (notifTab === 'alerts') return n.severity === 'critical' || n.severity === 'warning';
                    return true;
                  })
                  .map((n) => (
                    <div key={n.id} className={`notif-card sev-${n.severity} ${n.is_read ? '' : 'unread'}`}>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, marginBottom: 4 }}>
                        <span style={{ fontWeight: 700 }}>{n.title}</span>
                        <span className={`badge ${n.severity === 'critical' ? 'badge-danger' : n.severity === 'warning' ? 'badge-warn' : n.severity === 'success' ? 'badge-active' : 'badge-muted'}`}>
                          {n.category}
                        </span>
                      </div>
                      <p style={{ margin: '0 0 8px', color: 'var(--slate-700)', lineHeight: 1.4 }}>{n.message}</p>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                        <span style={{ fontSize: 11, color: 'var(--slate-500)' }}>
                          {n.occurred_at ? new Date(n.occurred_at).toLocaleString() : 'Live'}
                        </span>
                        <div style={{ display: 'flex', gap: 6 }}>
                          {n.app_slug && (
                            <button
                              className="btn btn-teal"
                              style={{ padding: '3px 8px', fontSize: 11 }}
                              onClick={() => { setNotifOpen(false); setActiveView(n.app_slug!); }}
                            >
                              Open →
                            </button>
                          )}
                          {n.source === 'stored' && !n.is_read && n.numeric_id && (
                            <button
                              className="btn btn-outline"
                              style={{ padding: '3px 8px', fontSize: 11 }}
                              onClick={() => markNotifRead.mutate(n.numeric_id!)}
                            >
                              Mark Read
                            </button>
                          )}
                        </div>
                      </div>
                    </div>
                  ))}
                {(notificationsQuery.data?.notifications ?? []).length === 0 && (
                  <div style={{ textAlign: 'center', padding: 28, color: 'var(--slate-500)', fontSize: 13 }}>
                    All caught up! No active alerts or notifications.
                  </div>
                )}
              </div>
            )}
          </div>
        </div>
      )}

      {notice && (
        <div className="toast-container">
          <div className={`toast-card ${notice.startsWith('Error:') ? 'toast-error' : 'toast-success'}`}>
            <div style={{ flex: 1 }}>
              <div style={{ fontWeight: 700, fontSize: 12, textTransform: 'uppercase', letterSpacing: '0.06em', color: notice.startsWith('Error:') ? '#ff6b6b' : '#4ade80', marginBottom: 3 }}>
                {notice.startsWith('Error:') ? 'Action Error' : 'Boltoni ERP Notification'}
              </div>
              <div>{notice}</div>
            </div>
            <button
              className="btn btn-outline"
              style={{ padding: '2px 8px', fontSize: 11, background: 'rgba(255,255,255,0.1)', color: '#fff', borderColor: 'rgba(255,255,255,0.2)' }}
              onClick={() => setNotice(null)}
            >
              ✕
            </button>
          </div>
        </div>
      )}

      {detailApp && (() => {
        const appSubs = allModules150.filter((m) => m.app_slug === detailApp.slug);
        const isActive = detailApp.slug === 'platform-core' || detailApp.installation_status === 'active';
        return (
          <div className="modal-backdrop" onClick={() => setDetailApp(null)}>
            <div className="command-modal" style={{ maxWidth: 740, width: '94vw', maxHeight: '86vh', display: 'flex', flexDirection: 'column', padding: 0, overflow: 'hidden' }} onClick={(e) => e.stopPropagation()}>
              <div style={{ padding: '18px 22px', borderBottom: '1px solid var(--slate-200)', display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 12 }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap', marginBottom: 4 }}>
                    <strong style={{ display: 'inline-flex', alignItems: 'center', gap: 8, fontSize: 18 }}>
                      {appIcon(detailApp.slug)} {detailApp.name}
                    </strong>
                    <span className={`badge ${isActive ? 'badge-active' : detailApp.installation_status === 'disabled' ? 'badge-warn' : 'badge-muted'}`}>
                      {detailApp.installation_status}
                    </span>
                  </div>
                  <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>
                    SKU: <code>{detailApp.sku}</code> • v{detailApp.latest_version} • {appSubs.length} Supporting Sub-Modules
                  </div>
                </div>
                <button className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setDetailApp(null)}>✕ Close</button>
              </div>

              <div style={{ padding: '18px 22px', overflowY: 'auto', flex: 1, display: 'flex', flexDirection: 'column', gap: 16 }}>
                <div>
                  <div style={{ fontSize: 11, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: 'var(--slate-500)', marginBottom: 6 }}>
                    Application Overview & Core Capabilities
                  </div>
                  <p style={{ margin: 0, fontSize: 13.5, lineHeight: 1.55, color: 'var(--slate-800)' }}>{detailApp.description}</p>
                </div>

                <div>
                  <div style={{ fontSize: 11, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: 'var(--slate-500)', marginBottom: 8 }}>
                    Included Built-In Enterprise Features
                  </div>
                  <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                    {[
                      'AI Executive Brief',
                      'Live Health Score',
                      'No-Code IF/THEN Rules',
                      'Budgets & Spend Alerts',
                      'SLA Escalation Tracker',
                      'SOP Checklists & Runbooks',
                      'Team @Mention Feed',
                      'Approval Workflows',
                      'KPI / OKR Targets',
                      'Document & Policy Vault',
                      'Outbound Webhooks',
                      'Custom Fields & Jobs',
                      'Kanban + Table Views',
                      'CSV / JSON / PDF Export',
                      'Immutable Audit Trail',
                    ].map((feat) => (
                      <span key={feat} className="badge badge-muted" style={{ fontSize: 11 }}>{feat}</span>
                    ))}
                  </div>
                </div>

                <div>
                  <div style={{ fontSize: 11, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: 'var(--slate-500)', marginBottom: 8 }}>
                    Supporting Sub-Modules Unlocked by {detailApp.name} ({appSubs.length})
                  </div>
                  <div style={{ display: 'grid', gap: 8 }}>
                    {appSubs.map((m) => (
                      <div key={m.num} style={{ padding: '10px 12px', borderRadius: 10, border: '1px solid var(--slate-200)', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 12 }}>
                        <div>
                          <div style={{ display: 'flex', alignItems: 'center', gap: 6, marginBottom: 2 }}>
                            <code style={{ fontSize: 11.5 }}>#{m.num}</code>
                            <strong style={{ fontSize: 13.5 }}>{m.name}</strong>
                            <span className="badge badge-muted" style={{ fontSize: 10.5 }}>{m.family}</span>
                          </div>
                          <div style={{ fontSize: 12.5, color: 'var(--slate-600)' }}>{m.scope}</div>
                        </div>
                        {isActive && (
                          <button
                            className="btn btn-teal"
                            style={{ padding: '4px 10px', fontSize: 11.5, whiteSpace: 'nowrap' }}
                            onClick={() => { setDetailApp(null); openSpecificModule(m.num); }}
                          >
                            Open →
                          </button>
                        )}
                      </div>
                    ))}
                    {appSubs.length === 0 && (
                      <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}>All core capabilities are built directly into the main application workspace.</div>
                    )}
                  </div>
                </div>
              </div>

              <div style={{ padding: '14px 22px', borderTop: '1px solid var(--slate-200)', display: 'flex', justifyContent: 'flex-end', gap: 8, background: 'var(--slate-50)' }}>
                <button className="btn btn-outline" onClick={() => setDetailApp(null)}>Close</button>
                {detailApp.slug !== 'platform-core' && (
                  isActive ? (
                    <button className="btn btn-teal" onClick={() => { setActiveView(detailApp.slug); setDetailApp(null); }}>
                      Open {detailApp.name}
                    </button>
                  ) : detailApp.installation_status === 'disabled' ? (
                    <button className="btn btn-primary" onClick={() => { appAction.mutate({ slug: detailApp.slug, action: 'activate' }); setDetailApp(null); }}>
                      Re-Activate Application
                    </button>
                  ) : !detailApp.entitled ? (
                    <button className="btn btn-primary" onClick={() => { appAction.mutate({ slug: detailApp.slug, action: 'entitle' }); setDetailApp(null); }}>
                      Add to Plan
                    </button>
                  ) : (
                    <button className="btn btn-teal" onClick={() => { appAction.mutate({ slug: detailApp.slug, action: 'install' }); setDetailApp(null); }}>
                      Install & Unlock {appSubs.length} Sub-Modules
                    </button>
                  )
                )}
              </div>
            </div>
          </div>
        );
      })()}

      {cmdOpen && (
        <div className="modal-backdrop" onClick={() => setCmdOpen(false)}>
          <div className="command-modal" onClick={(e) => e.stopPropagation()}>
            <div style={{ padding: 14, borderBottom: '1px solid var(--slate-200)' }}>
              <input
                autoFocus
                className="input"
                placeholder={`Search live records across all 40 ERP apps OR jump to any of the ${allModules150.length || 600} modules...`}
                value={cmdQuery}
                onChange={(e) => setCmdQuery(e.target.value)}
              />
            </div>
            <div style={{ maxHeight: 380, overflowY: 'auto', padding: 8 }}>
              {(globalSearchQuery.data?.results ?? []).length > 0 && (
                <div style={{ marginBottom: 8, paddingBottom: 8, borderBottom: '1px solid var(--slate-200)' }}>
                  <div style={{ fontSize: 11, fontWeight: 700, textTransform: 'uppercase', color: 'var(--slate-500)', padding: '4px 10px' }}>
                    Live ERP Records
                  </div>
                  {(globalSearchQuery.data?.results ?? []).map((r) => (
                    <button
                      key={`${r.app_slug}-${r.type}-${r.id}`}
                      className="nav-btn"
                      style={{ color: 'var(--slate-900)' }}
                      onClick={() => { setCmdOpen(false); setActiveView(r.app_slug); }}
                    >
                      <span className="nav-btn-left">
                        <span className="badge badge-brand">{r.type}</span> <strong>{r.label}</strong>
                        <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>({r.sub})</span>
                      </span>
                      <span className="badge badge-active">{r.app_slug}</span>
                    </button>
                  ))}
                </div>
              )}
              {cmdMatches.map((m) => (
                <button
                  key={m.num}
                  className="nav-btn"
                  style={{ color: 'var(--slate-900)' }}
                  onClick={() => openSpecificModule(m.num)}
                >
                  <span className="nav-btn-left">
                    <code>#{m.num}</code> <strong>{m.name}</strong>
                    <span style={{ fontSize: 12, color: 'var(--slate-500)' }}>— {m.family}</span>
                  </span>
                  <span className={`badge ${m.installed ? 'badge-active' : 'badge-muted'}`}>{m.app_slug}</span>
                </button>
              ))}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
