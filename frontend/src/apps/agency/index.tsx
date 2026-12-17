import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function AgencyApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'brands' | 'content' | 'ads' | 'seo' | 'influencers' | 'retainers' | 'briefs'>('brands');

  // Brand Kit form
  const [bkClient, setBkClient] = useState('');
  const [bkPrim, setBkPrim] = useState('#E00000');
  const [bkSec, setBkSec] = useState('#0B0D12');
  const [bkFont, setBkFont] = useState('Inter / Space Grotesk');
  const [bkTone, setBkTone] = useState('Bold, modern, trustworthy');

  // Content Calendar form
  const [cClient, setCClient] = useState('');
  const [cChan, setCChan] = useState('Instagram');
  const [cTitle, setCTitle] = useState('');
  const [cFormat, setCFormat] = useState('Reel / Video');
  const [cDate, setCDate] = useState('');

  // Paid Ads form
  const [adClient, setAdClient] = useState('');
  const [adPlat, setAdPlat] = useState('Meta Ads');
  const [adName, setAdName] = useState('');
  const [adSpend, setAdSpend] = useState('2500');
  const [adRev, setAdRev] = useState('11250');

  // SEO form
  const [seoClient, setSeoClient] = useState('');
  const [seoKw, setSeoKw] = useState('');
  const [seoVol, setSeoVol] = useState('3400');
  const [seoRank, setSeoRank] = useState('14');

  // Influencer form
  const [infHandle, setInfHandle] = useState('');
  const [infPlat, setInfPlat] = useState('Instagram');
  const [infFoll, setInfFoll] = useState('120');
  const [infClient, setInfClient] = useState('');
  const [infDeliv, setInfDeliv] = useState('');
  const [infFee, setInfFee] = useState('1800');

  // Retainer form
  const [retClient, setRetClient] = useState('');
  const [retTier, setRetTier] = useState<'full_service' | 'branding' | 'performance_ads' | 'social_media' | 'seo'>('full_service');
  const [retFee, setRetFee] = useState('6500');
  const [retHrs, setRetHrs] = useState('40');
  const [retLead, setRetLead] = useState('');

  // Creative Brief form
  const [brClient, setBrClient] = useState('');
  const [brTitle, setBrTitle] = useState('');
  const [brType, setBrType] = useState('Brand Identity');
  const [brDes, setBrDes] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'agency'],
    queryFn: () =>
      apiRequest<{
        brand_kits: Array<{ id: number; client_name: string; primary_color: string; secondary_color: string; typography: string; tone_of_voice: string; version: string }>;
        content_calendar: Array<{ id: number; client_name: string; channel: string; title: string; format: string; scheduled_date: string; status: string }>;
        ad_campaigns: Array<{ id: number; client_name: string; platform: string; campaign_name: string; ad_spend: string; clicks: number; conversions: number; revenue_attributed: string; status: string }>;
        seo_keywords: Array<{ id: number; client_name: string; keyword: string; monthly_volume: number; current_rank: number; target_rank: number }>;
        influencers: Array<{ id: number; creator_handle: string; platform: string; followers_k: number; client_name: string; deliverable: string; fee: string; status: string }>;
        retainers: Array<{ id: number; client_name: string; scope_tier: string; monthly_fee: string; contracted_hours: string; hours_logged: string; account_lead: string; status: string }>;
        briefs: Array<{ id: number; brief_code: string; client_name: string; title: string; asset_type: string; designer: string; revision_round: number; status: string }>;
        kpis: { brand_kits: number; pending_client_review: number; total_ad_spend: number; blended_roas: number; top_10_keywords: number; retainer_mrr: number; open_briefs: number };
      }>('/api/v1/agency/overview', { context: ctx }),
  });

  const inv = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'agency'] });

  const addBk = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/brand-kits', { method: 'POST', context: ctx, body: { client_name: bkClient, primary_color: bkPrim, secondary_color: bkSec, typography: bkFont, tone_of_voice: bkTone } }),
    onSuccess: () => { setBkClient(''); inv(); },
  });

  const bumpBk = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/agency/brand-kits/${id}/version`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addContent = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/content', { method: 'POST', context: ctx, body: { client_name: cClient, channel: cChan, title: cTitle, format: cFormat, scheduled_date: cDate || undefined } }),
    onSuccess: () => { setCTitle(''); inv(); },
  });

  const moveContent = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/agency/content/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const addAd = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/ads', { method: 'POST', context: ctx, body: { client_name: adClient, platform: adPlat, campaign_name: adName, ad_spend: Number(adSpend), revenue_attributed: Number(adRev) } }),
    onSuccess: () => { setAdName(''); inv(); },
  });

  const logConv = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/agency/ads/${id}/conversion`, { method: 'POST', context: ctx, body: { add_revenue: 1500, add_conversions: 5 } }),
    onSuccess: inv,
  });

  const addSeo = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/seo', { method: 'POST', context: ctx, body: { client_name: seoClient, keyword: seoKw, monthly_volume: Number(seoVol), current_rank: Number(seoRank) } }),
    onSuccess: () => { setSeoKw(''); inv(); },
  });

  const boostRank = useMutation({
    mutationFn: ({ id, current_rank }: { id: number; current_rank: number }) => apiRequest(`/api/v1/agency/seo/${id}/rank`, { method: 'POST', context: ctx, body: { current_rank } }),
    onSuccess: inv,
  });

  const addInf = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/influencers', { method: 'POST', context: ctx, body: { creator_handle: infHandle, platform: infPlat, followers_k: Number(infFoll), client_name: infClient, deliverable: infDeliv, fee: Number(infFee) } }),
    onSuccess: () => { setInfHandle(''); setInfDeliv(''); inv(); },
  });

  const moveInf = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/agency/influencers/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: inv,
  });

  const toggleAd = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/agency/ads/${id}/toggle`, { method: 'POST', context: ctx }),
    onSuccess: inv,
  });

  const addRet = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/retainers', { method: 'POST', context: ctx, body: { client_name: retClient, scope_tier: retTier, monthly_fee: Number(retFee), contracted_hours: Number(retHrs), account_lead: retLead } }),
    onSuccess: () => { setRetClient(''); setRetLead(''); inv(); },
  });

  const logHrs = useMutation({
    mutationFn: ({ id, add_hours }: { id: number; add_hours: number }) => apiRequest(`/api/v1/agency/retainers/${id}/hours`, { method: 'POST', context: ctx, body: { add_hours } }),
    onSuccess: inv,
  });

  const addBrief = useMutation({
    mutationFn: () => apiRequest('/api/v1/agency/briefs', { method: 'POST', context: ctx, body: { client_name: brClient, title: brTitle, asset_type: brType, designer: brDes } }),
    onSuccess: () => { setBrClient(''); setBrTitle(''); setBrDes(''); inv(); },
  });

  const moveBrief = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'revision' | 'approve' }) => apiRequest(`/api/v1/agency/briefs/${id}/update`, { method: 'POST', context: ctx, body: { action } }),
    onSuccess: inv,
  });

  const brands = q.data?.brand_kits ?? [];
  const content = q.data?.content_calendar ?? [];
  const ads = q.data?.ad_campaigns ?? [];
  const seo = q.data?.seo_keywords ?? [];
  const influencers = q.data?.influencers ?? [];
  const retainers = q.data?.retainers ?? [];
  const briefs = q.data?.briefs ?? [];
  const k = q.data?.kpis;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Digital Marketing, Creative & Branding Agency Suite</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Client Brand Kits & identity guidelines, social Content Calendar approvals, Paid Media ROAS tracking, SEO rankings, and Influencer ops.
          </p>
        </div>
        <button
          className="btn btn-outline"
          onClick={() => exportToCsv(`agency-${tab}.csv`, tab === 'brands' ? brands : tab === 'content' ? content : tab === 'ads' ? ads : tab === 'seo' ? seo : influencers)}
        >
          Export CSV
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Client Brand Kits</div><div className="kpi-value">{k?.brand_kits ?? 0}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Pending Client Review</div><div className="kpi-value">{k?.pending_client_review ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Blended Paid Media ROAS</div><div className="kpi-value">{k?.blended_roas ?? 0}x</div><div className="kpi-sub">Total Ad Spend: ${(k?.total_ad_spend ?? 0).toLocaleString()}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">SEO Top-10 Keywords</div><div className="kpi-value">{k?.top_10_keywords ?? 0}</div></div>
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}>
        <button className={`btn ${tab === 'brands' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('brands')}>Brand Kits ({brands.length})</button>
        <button className={`btn ${tab === 'content' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('content')}>Content Calendar ({content.length})</button>
        <button className={`btn ${tab === 'ads' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('ads')}>Paid Media & ROAS ({ads.length})</button>
        <button className={`btn ${tab === 'seo' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('seo')}>SEO Rankings ({seo.length})</button>
        <button className={`btn ${tab === 'influencers' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('influencers')}>Influencers ({influencers.length})</button>
        <button className={`btn ${tab === 'retainers' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('retainers')}>Client Retainers ({retainers.length})</button>
        <button className={`btn ${tab === 'briefs' ? 'btn-teal' : 'btn-outline'}`} onClick={() => setTab('briefs')}>Creative Briefs ({briefs.length})</button>
      </div>

      {tab === 'brands' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Client Brand Identity Kits & Design Guidelines</h3>
          <form onSubmit={(e) => { e.preventDefault(); addBk.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Brand Name" value={bkClient} onChange={(e) => setBkClient(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
              <input type="color" value={bkPrim} onChange={(e) => setBkPrim(e.target.value)} title="Primary Brand Color" style={{ width: 42, height: 36, border: 'none', cursor: 'pointer' }} />
              <input type="color" value={bkSec} onChange={(e) => setBkSec(e.target.value)} title="Secondary Brand Color" style={{ width: 42, height: 36, border: 'none', cursor: 'pointer' }} />
              <input className="input" placeholder="Typography" value={bkFont} onChange={(e) => setBkFont(e.target.value)} />
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" placeholder="Tone of Voice" value={bkTone} onChange={(e) => setBkTone(e.target.value)} />
              <button className="btn btn-teal" type="submit">Create Kit</button>
            </div>
          </form>
          <div className="grid-2">
            {brands.map((b) => (
              <div key={b.id} style={{ padding: 14, borderRadius: 12, border: '1px solid var(--slate-200)', display: 'flex', flexDirection: 'column', gap: 8 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <strong>{b.client_name}</strong>
                  <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                    <span className="badge badge-active">{b.version}</span>
                    <button className="btn btn-outline" style={{ padding: '2px 7px', fontSize: 11 }} onClick={() => bumpBk.mutate(b.id)}>+0.1</button>
                  </div>
                </div>
                <div style={{ display: 'flex', gap: 10, alignItems: 'center' }}>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 12 }}>
                    <span style={{ width: 18, height: 18, borderRadius: 5, background: b.primary_color, border: '1px solid rgba(0,0,0,0.15)' }} />
                    <code>{b.primary_color}</code>
                  </span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 12 }}>
                    <span style={{ width: 18, height: 18, borderRadius: 5, background: b.secondary_color, border: '1px solid rgba(0,0,0,0.15)' }} />
                    <code>{b.secondary_color}</code>
                  </span>
                </div>
                <div style={{ fontSize: 12.5 }}><strong>Fonts:</strong> {b.typography}</div>
                <div style={{ fontSize: 12.5, color: 'var(--slate-500)' }}><strong>Voice:</strong> {b.tone_of_voice}</div>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'content' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Social Media & Content Calendar (Client Approval Flow)</h3>
          <form onSubmit={(e) => { e.preventDefault(); addContent.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={cClient} onChange={(e) => setCClient(e.target.value)} required />
            <select className="select" value={cChan} onChange={(e) => setCChan(e.target.value)}>
              <option>Instagram</option><option>LinkedIn</option><option>TikTok</option><option>YouTube</option><option>X</option><option>Blog / SEO</option>
            </select>
            <input className="input" placeholder="Post / Creative Title" value={cTitle} onChange={(e) => setCTitle(e.target.value)} required />
            <input className="input" placeholder="Format (Reel, Carousel, Blog)" value={cFormat} onChange={(e) => setCFormat(e.target.value)} />
            <input className="input" type="date" value={cDate} onChange={(e) => setCDate(e.target.value)} />
            <button className="btn btn-teal" type="submit">Schedule Deliverable</button>
          </form>
          <table className="table">
            <thead><tr><th>Date</th><th>Client</th><th>Channel</th><th>Deliverable</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {content.map((c) => (
                <tr key={c.id}>
                  <td>{c.scheduled_date}</td><td><strong>{c.client_name}</strong></td><td><span className="badge badge-muted">{c.channel}</span></td>
                  <td><strong>{c.title}</strong> ({c.format})</td>
                  <td><span className={`badge ${c.status === 'published' ? 'badge-active' : 'badge-warn'}`}>{c.status}</span></td>
                  <td>
                    {c.status !== 'published' && (
                      <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveContent.mutate({ id: c.id, status: c.status === 'client_review' ? 'approved' : 'published' })}>
                        {c.status === 'client_review' ? 'Client Approve' : 'Publish'}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'ads' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Paid Media Ad Campaigns & Live ROAS</h3>
          <form onSubmit={(e) => { e.preventDefault(); addAd.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={adClient} onChange={(e) => setAdClient(e.target.value)} required />
            <select className="select" value={adPlat} onChange={(e) => setAdPlat(e.target.value)}>
              <option>Meta Ads</option><option>Google Ads</option><option>LinkedIn Ads</option><option>TikTok Ads</option>
            </select>
            <input className="input" placeholder="Campaign Name" value={adName} onChange={(e) => setAdName(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Ad Spend ($)" value={adSpend} onChange={(e) => setAdSpend(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Attributed Revenue ($)" value={adRev} onChange={(e) => setAdRev(e.target.value)} />
            <button className="btn btn-teal" type="submit">Launch Ad Tracker</button>
          </form>
          <table className="table">
            <thead><tr><th>Client</th><th>Platform</th><th>Campaign</th><th>Spend</th><th>Revenue</th><th>ROAS</th><th>Action</th></tr></thead>
            <tbody>
              {ads.map((a) => {
                const spend = Number(a.ad_spend);
                const rev = Number(a.revenue_attributed);
                const roas = spend > 0 ? (rev / spend).toFixed(2) : '0.00';
                return (
                  <tr key={a.id}>
                    <td><strong>{a.client_name}</strong></td><td><span className="badge badge-muted">{a.platform}</span></td><td>{a.campaign_name}</td>
                    <td>${spend.toLocaleString()}</td><td><strong>${rev.toLocaleString()}</strong></td>
                    <td><span className={`badge ${Number(roas) >= 3 ? 'badge-active' : 'badge-warn'}`}>{roas}x</span></td>
                    <td>
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => logConv.mutate(a.id)}>+$1.5k</button>
                        <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => toggleAd.mutate(a.id)}>{a.status === 'active' ? 'Pause' : 'Resume'}</button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'seo' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>SEO Keyword Ranking Tracker</h3>
          <form onSubmit={(e) => { e.preventDefault(); addSeo.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={seoClient} onChange={(e) => setSeoClient(e.target.value)} required />
            <input className="input" placeholder="Target Keyword" value={seoKw} onChange={(e) => setSeoKw(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="Monthly Vol" value={seoVol} onChange={(e) => setSeoVol(e.target.value)} />
              <input className="input" type="number" placeholder="Rank #" value={seoRank} onChange={(e) => setSeoRank(e.target.value)} />
              <button className="btn btn-teal" type="submit">Track</button>
            </div>
          </form>
          <table className="table">
            <thead><tr><th>Client</th><th>Keyword</th><th>Monthly Vol</th><th>Current Rank</th><th>Target</th><th>Update</th></tr></thead>
            <tbody>
              {seo.map((s) => (
                <tr key={s.id}>
                  <td><strong>{s.client_name}</strong></td><td><code>{s.keyword}</code></td><td>{s.monthly_volume.toLocaleString()}</td>
                  <td><span className={`badge ${s.current_rank <= 10 ? 'badge-active' : 'badge-warn'}`}>#{s.current_rank}</span></td>
                  <td>#{s.target_rank}</td>
                  <td>{s.current_rank > 1 && <button className="btn btn-outline" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => boostRank.mutate({ id: s.id, current_rank: Math.max(1, s.current_rank - 3) })}>↑ Climb 3</button>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'influencers' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Influencer & Creator Partnerships</h3>
          <form onSubmit={(e) => { e.preventDefault(); addInf.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Creator Handle (@name)" value={infHandle} onChange={(e) => setInfHandle(e.target.value)} required />
            <select className="select" value={infPlat} onChange={(e) => setInfPlat(e.target.value)}>
              <option>Instagram</option><option>YouTube</option><option>TikTok</option><option>LinkedIn</option>
            </select>
            <input className="input" placeholder="Client Brand" value={infClient} onChange={(e) => setInfClient(e.target.value)} required />
            <input className="input" placeholder="Deliverable (e.g. 2 Reels + Story)" value={infDeliv} onChange={(e) => setInfDeliv(e.target.value)} required />
            <div style={{ display: 'flex', gap: 6 }}>
              <input className="input" type="number" placeholder="Followers (k)" value={infFoll} onChange={(e) => setInfFoll(e.target.value)} />
              <input className="input" type="number" step="0.01" placeholder="Fee ($)" value={infFee} onChange={(e) => setInfFee(e.target.value)} required />
            </div>
            <button className="btn btn-teal" type="submit">Add Creator</button>
          </form>
          <table className="table">
            <thead><tr><th>Creator</th><th>Client</th><th>Deliverable</th><th>Fee</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {influencers.map((inf) => {
                const nextSt = inf.status === 'shortlisted' ? 'contracted' : inf.status === 'contracted' ? 'live' : 'paid';
                return (
                  <tr key={inf.id}>
                    <td><strong>{inf.creator_handle}</strong> ({inf.platform} • {inf.followers_k}k)</td>
                    <td>{inf.client_name}</td><td>{inf.deliverable}</td><td><strong>${Number(inf.fee).toLocaleString()}</strong></td>
                    <td><span className={`badge ${inf.status === 'paid' ? 'badge-active' : 'badge-warn'}`}>{inf.status}</span></td>
                    <td>{inf.status !== 'paid' && <button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => moveInf.mutate({ id: inf.id, status: nextSt })}>→ {nextSt}</button>}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'retainers' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Monthly Client Retainers & Hours Burn Tracker (MRR: ${(k?.retainer_mrr ?? 0).toLocaleString()})</h3>
          <form onSubmit={(e) => { e.preventDefault(); addRet.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={retClient} onChange={(e) => setRetClient(e.target.value)} required />
            <select className="select" value={retTier} onChange={(e) => setRetTier(e.target.value as 'full_service' | 'branding' | 'performance_ads' | 'social_media' | 'seo')}>
              <option value="full_service">Full-Service Retainer</option><option value="branding">Brand & Design</option><option value="performance_ads">Performance Ads</option><option value="social_media">Social Media</option><option value="seo">SEO & Content</option>
            </select>
            <input className="input" placeholder="Account Strategist" value={retLead} onChange={(e) => setRetLead(e.target.value)} required />
            <input className="input" type="number" step="0.01" placeholder="Monthly Fee ($)" value={retFee} onChange={(e) => setRetFee(e.target.value)} required />
            <input className="input" type="number" step="1" placeholder="Contracted Hrs/mo" value={retHrs} onChange={(e) => setRetHrs(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Add Retainer</button>
          </form>
          <table className="table">
            <thead><tr><th>Client</th><th>Scope & Lead</th><th>Monthly Fee</th><th>Hours Burn</th><th>Status</th><th>Log</th></tr></thead>
            <tbody>
              {retainers.map((r) => {
                const burnPct = Math.min(150, Math.round((Number(r.hours_logged) / Math.max(1, Number(r.contracted_hours))) * 100));
                return (
                  <tr key={r.id}>
                    <td><strong>{r.client_name}</strong></td>
                    <td>{r.scope_tier} • {r.account_lead}</td>
                    <td><strong>${Number(r.monthly_fee).toLocaleString()}/mo</strong></td>
                    <td>{Number(r.hours_logged)} / {Number(r.contracted_hours)} hrs ({burnPct}%)</td>
                    <td><span className={`badge ${r.status === 'over_serviced' ? 'badge-danger' : 'badge-active'}`}>{r.status}</span></td>
                    <td><button className="btn btn-primary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => logHrs.mutate({ id: r.id, add_hours: 5 })}>+5 hrs</button></td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'briefs' && (
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Creative Briefs & Design Revision Rounds</h3>
          <form onSubmit={(e) => { e.preventDefault(); addBrief.mutate(); }} className="grid-3" style={{ marginBottom: 14 }}>
            <input className="input" placeholder="Client Name" value={brClient} onChange={(e) => setBrClient(e.target.value)} required />
            <input className="input" placeholder="Deliverable Title (e.g. Logo & Packaging Rebrand)" value={brTitle} onChange={(e) => setBrTitle(e.target.value)} required />
            <input className="input" placeholder="Asset Type (Logo, UI/UX, Video)" value={brType} onChange={(e) => setBrType(e.target.value)} />
            <input className="input" placeholder="Lead Designer" value={brDes} onChange={(e) => setBrDes(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Create Creative Brief</button>
          </form>
          <table className="table">
            <thead><tr><th>Brief #</th><th>Client & Deliverable</th><th>Designer</th><th>Round</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              {briefs.map((b) => (
                <tr key={b.id}>
                  <td><code>{b.brief_code}</code></td>
                  <td><strong>{b.title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{b.client_name} • {b.asset_type}</div></td>
                  <td>{b.designer}</td>
                  <td><code>R{b.revision_round}</code></td>
                  <td><span className={`badge ${b.status === 'final_approved' ? 'badge-active' : 'badge-warn'}`}>{b.status}</span></td>
                  <td>
                    {b.status !== 'final_approved' && (
                      <div style={{ display: 'flex', gap: 5 }}>
                        <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => moveBrief.mutate({ id: b.id, action: 'revision' })}>+Revision</button>
                        <button className="btn btn-teal" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => moveBrief.mutate({ id: b.id, action: 'approve' })}>Final Approve</button>
                      </div>
                    )}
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
