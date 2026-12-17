import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Palette, RotateCcw, Save, Upload } from 'lucide-react';
import { apiRequest } from '../lib/api';

export interface PlatformBranding {
  brand_name: string;
  brand_subtitle: string;
  logo_url: string;
  primary_color: string;
  secondary_color: string;
  accent_color: string;
  font_family: string;
  hero_badge: string;
  hero_headline: string;
  hero_description: string;
  login_title: string;
  login_subtitle: string;
  signup_title: string;
  signup_subtitle: string;
  announcement_banner: string;
  footer_text: string;
  feature_highlights: Array<{ title: string; desc: string }>;
  custom_css: string;
}

const FONT_OPTIONS = ['Inter', 'Plus Jakarta Sans', 'Poppins', 'Montserrat', 'Roboto', 'DM Sans', 'Outfit', 'System UI'];

const THEME_PRESETS = [
  { name: 'Boltoni Crimson', primary: '#E00000', secondary: '#0B0D12', accent: '#10B981' },
  { name: 'Royal Sapphire', primary: '#2563EB', secondary: '#0F172A', accent: '#06B6D4' },
  { name: 'Emerald Fintech', primary: '#059669', secondary: '#062019', accent: '#10B981' },
  { name: 'Obsidian Gold', primary: '#D97706', secondary: '#111114', accent: '#F59E0B' },
  { name: 'Violet SaaS', primary: '#7C3AED', secondary: '#130F26', accent: '#EC4899' },
];

export function applyFavicon(logoUrl: string) {
  const trimmed = (logoUrl || '').trim();
  if (!trimmed) return;

  let mimeType = '';
  const dataMatch = trimmed.match(/^data:([^;]+);/i);
  if (dataMatch) {
    mimeType = dataMatch[1];
  } else if (/\.svg(\?.*)?$/i.test(trimmed)) {
    mimeType = 'image/svg+xml';
  } else if (/\.png(\?.*)?$/i.test(trimmed)) {
    mimeType = 'image/png';
  } else if (/\.ico(\?.*)?$/i.test(trimmed)) {
    mimeType = 'image/x-icon';
  } else if (/\.jpe?g(\?.*)?$/i.test(trimmed)) {
    mimeType = 'image/jpeg';
  } else if (/\.webp(\?.*)?$/i.test(trimmed)) {
    mimeType = 'image/webp';
  }

  document.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"], link[rel="apple-touch-icon"]').forEach((el) => el.remove());

  for (const rel of ['icon', 'shortcut icon', 'apple-touch-icon']) {
    const link = document.createElement('link');
    link.rel = rel;
    if (mimeType && rel !== 'apple-touch-icon') {
      link.type = mimeType;
    }
    link.href = trimmed;
    document.head.appendChild(link);
  }
}

export function BrandingCmsEditor() {
  const qc = useQueryClient();
  const [form, setForm] = useState<PlatformBranding | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const q = useQuery({
    queryKey: ['public', 'branding'],
    queryFn: () => apiRequest<{ data: PlatformBranding }>('/api/v1/public/branding'),
  });

  useEffect(() => {
    if (q.data?.data && !form) {
      setForm(q.data.data);
    }
  }, [q.data, form]);

  const saveMut = useMutation({
    mutationFn: (payload: PlatformBranding) =>
      apiRequest<{ data: PlatformBranding }>('/api/v1/super-admin/branding', { method: 'POST', body: payload }),
    onSuccess: (res) => {
      setForm(res.data);
      applyFavicon(res.data.logo_url);
      setNotice('Branding & Login Page CMS published live across the entire platform!');
      qc.invalidateQueries({ queryKey: ['public', 'branding'] });
    },
  });

  const resetMut = useMutation({
    mutationFn: () => apiRequest<{ data: PlatformBranding }>('/api/v1/super-admin/branding/reset', { method: 'POST' }),
    onSuccess: (res) => {
      setForm(res.data);
      applyFavicon(res.data.logo_url);
      setNotice('Restored default Boltoni ERP branding & CMS copy.');
      qc.invalidateQueries({ queryKey: ['public', 'branding'] });
    },
  });

  if (!form) {
    return <div className="card">Loading Branding & Login CMS...</div>;
  }

  function handleLogoUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
      if (typeof reader.result === 'string') {
        const dataUrl = reader.result;
        setForm((prev) => (prev ? { ...prev, logo_url: dataUrl } : prev));
        applyFavicon(dataUrl);
      }
    };
    reader.readAsDataURL(file);
  }

  function updateHighlight(idx: number, key: 'title' | 'desc', value: string) {
    setForm((prev) => {
      if (!prev) return prev;
      const next = [...prev.feature_highlights];
      next[idx] = { ...next[idx], [key]: value };
      return { ...prev, feature_highlights: next };
    });
  }

  function addHighlight() {
    setForm((prev) =>
      prev ? { ...prev, feature_highlights: [...prev.feature_highlights, { title: 'New Capability', desc: 'Describe this ERP feature highlight...' }] } : prev
    );
  }

  function removeHighlight(idx: number) {
    setForm((prev) =>
      prev ? { ...prev, feature_highlights: prev.feature_highlights.filter((_, i) => i !== idx) } : prev
    );
  }

  return (
    <div style={{ display: 'grid', gap: 16 }}>
      <div className="card">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 14 }}>
          <div>
            <h3 className="card-title" style={{ margin: 0, display: 'inline-flex', alignItems: 'center', gap: 8 }}>
              <Palette size={17} /> White-Label Branding, Theme &amp; Login Page CMS
            </h3>
            <p style={{ margin: '3px 0 0', fontSize: 12.5, color: 'var(--slate-500)' }}>
              Customize logos, Google fonts, theme colors, hero headlines, login/signup copy, feature cards, and custom CSS live.
            </p>
          </div>
          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <button
              className="btn btn-outline"
              disabled={resetMut.isPending}
              onClick={() => {
                if (window.confirm('Reset all branding, colors, fonts, and Login CMS copy to Boltoni defaults?')) {
                  resetMut.mutate();
                }
              }}
            >
              <RotateCcw size={14} /> Reset Defaults
            </button>
            <button className="btn btn-teal" disabled={saveMut.isPending} onClick={() => saveMut.mutate(form)}>
              <Save size={14} /> {saveMut.isPending ? 'Publishing...' : 'Save & Publish Live'}
            </button>
          </div>
        </div>

        {notice && <div className="alert alert-success" style={{ marginBottom: 14 }}>{notice}</div>}

        {/* 1. Brand Identity & Logo */}
        <div className="grid-2" style={{ marginBottom: 16 }}>
          <div style={{ display: 'grid', gap: 10, padding: 14, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
            <strong style={{ fontSize: 13 }}>1. Brand Identity &amp; Logo</strong>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 8 }}>
              <div>
                <label className="label">Brand Name</label>
                <input className="input" value={form.brand_name} onChange={(e) => setForm({ ...form, brand_name: e.target.value })} />
              </div>
              <div>
                <label className="label">Brand Subtitle</label>
                <input className="input" value={form.brand_subtitle} onChange={(e) => setForm({ ...form, brand_subtitle: e.target.value })} />
              </div>
            </div>
            <div>
              <label className="label">Logo URL (SVG / PNG / JPG)</label>
              <input className="input" value={form.logo_url} onChange={(e) => setForm({ ...form, logo_url: e.target.value })} placeholder="https://.../logo.svg" />
            </div>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 10, flexWrap: 'wrap' }}>
              <label className="btn btn-outline" style={{ cursor: 'pointer', fontSize: 12, padding: '6px 12px' }}>
                <Upload size={13} /> Upload Logo File
                <input type="file" accept="image/*" style={{ display: 'none' }} onChange={handleLogoUpload} />
              </label>
              <div style={{ padding: '6px 14px', borderRadius: 8, background: '#ffffff', border: `1px solid var(--slate-200)`, borderLeft: `4px solid ${form.primary_color}` }}>
                {form.logo_url ? (
                  <img src={form.logo_url} alt={form.brand_name} style={{ height: 28, maxWidth: 160, objectFit: 'contain' }} />
                ) : (
                  <strong style={{ color: form.primary_color }}>{form.brand_name}</strong>
                )}
              </div>
            </div>
          </div>

          {/* 2. Theme Colors & Typography */}
          <div style={{ display: 'grid', gap: 10, padding: 14, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
            <strong style={{ fontSize: 13 }}>2. Theme Palette &amp; Typography</strong>
            <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
              {THEME_PRESETS.map((p) => (
                <button
                  key={p.name}
                  type="button"
                  className="btn btn-outline"
                  style={{ padding: '3px 9px', fontSize: 11, display: 'inline-flex', alignItems: 'center', gap: 5 }}
                  onClick={() => setForm({ ...form, primary_color: p.primary, secondary_color: p.secondary, accent_color: p.accent })}
                >
                  <span style={{ width: 10, height: 10, borderRadius: 99, background: p.primary, display: 'inline-block' }} />
                  {p.name}
                </button>
              ))}
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 8 }}>
              <div>
                <label className="label">Primary Brand</label>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <input type="color" value={form.primary_color} onChange={(e) => setForm({ ...form, primary_color: e.target.value })} style={{ width: 34, height: 34, border: 'none', cursor: 'pointer' }} />
                  <input className="input" value={form.primary_color} onChange={(e) => setForm({ ...form, primary_color: e.target.value })} />
                </div>
              </div>
              <div>
                <label className="label">Dark / Sidebar</label>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <input type="color" value={form.secondary_color} onChange={(e) => setForm({ ...form, secondary_color: e.target.value })} style={{ width: 34, height: 34, border: 'none', cursor: 'pointer' }} />
                  <input className="input" value={form.secondary_color} onChange={(e) => setForm({ ...form, secondary_color: e.target.value })} />
                </div>
              </div>
              <div>
                <label className="label">Accent</label>
                <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                  <input type="color" value={form.accent_color} onChange={(e) => setForm({ ...form, accent_color: e.target.value })} style={{ width: 34, height: 34, border: 'none', cursor: 'pointer' }} />
                  <input className="input" value={form.accent_color} onChange={(e) => setForm({ ...form, accent_color: e.target.value })} />
                </div>
              </div>
            </div>
            <div>
              <label className="label">Typography Font Family (Google Fonts + System)</label>
              <select className="select" value={form.font_family} onChange={(e) => setForm({ ...form, font_family: e.target.value })}>
                {FONT_OPTIONS.map((f) => <option key={f} value={f}>{f}</option>)}
              </select>
            </div>
          </div>
        </div>

        {/* 3. Login & Signup Page Copy CMS */}
        <div style={{ padding: 14, borderRadius: 10, border: '1px solid var(--slate-200)', marginBottom: 16 }}>
          <strong style={{ fontSize: 13, display: 'block', marginBottom: 10 }}>3. Login &amp; Signup Page CMS Copy</strong>
          <div className="grid-2">
            <div>
              <label className="label">Hero Eyebrow Badge</label>
              <input className="input" value={form.hero_badge} onChange={(e) => setForm({ ...form, hero_badge: e.target.value })} />
            </div>
            <div>
              <label className="label">Public Login Announcement Banner (optional)</label>
              <input className="input" placeholder="e.g. Welcome to Boltoni ERP v2.0 — Now with 600 Modules!" value={form.announcement_banner} onChange={(e) => setForm({ ...form, announcement_banner: e.target.value })} />
            </div>
            <div>
              <label className="label">Hero Headline</label>
              <input className="input" value={form.hero_headline} onChange={(e) => setForm({ ...form, hero_headline: e.target.value })} />
            </div>
            <div>
              <label className="label">Hero Footer Trust Bar / Copyright</label>
              <input className="input" value={form.footer_text} onChange={(e) => setForm({ ...form, footer_text: e.target.value })} />
            </div>
          </div>
          <div style={{ marginTop: 10 }}>
            <label className="label">Hero Description</label>
            <textarea className="input" rows={2} value={form.hero_description} onChange={(e) => setForm({ ...form, hero_description: e.target.value })} />
          </div>
          <div className="grid-2" style={{ marginTop: 10 }}>
            <div>
              <label className="label">Login Card Title</label>
              <input className="input" value={form.login_title} onChange={(e) => setForm({ ...form, login_title: e.target.value })} />
            </div>
            <div>
              <label className="label">Login Card Subtitle</label>
              <input className="input" value={form.login_subtitle} onChange={(e) => setForm({ ...form, login_subtitle: e.target.value })} />
            </div>
            <div>
              <label className="label">Signup Card Title</label>
              <input className="input" value={form.signup_title} onChange={(e) => setForm({ ...form, signup_title: e.target.value })} />
            </div>
            <div>
              <label className="label">Signup Card Subtitle</label>
              <input className="input" value={form.signup_subtitle} onChange={(e) => setForm({ ...form, signup_subtitle: e.target.value })} />
            </div>
          </div>
        </div>

        {/* 4. Editable Login Feature Showcase Cards */}
        <div style={{ padding: 14, borderRadius: 10, border: '1px solid var(--slate-200)', marginBottom: 16 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
            <strong style={{ fontSize: 13 }}>4. Login Page Feature Showcase Cards ({form.feature_highlights.length})</strong>
            <button type="button" className="btn btn-outline" style={{ padding: '4px 10px', fontSize: 12 }} onClick={addHighlight}>+ Add Feature Card</button>
          </div>
          <div style={{ display: 'grid', gap: 8 }}>
            {form.feature_highlights.map((item, idx) => (
              <div key={idx} style={{ display: 'grid', gridTemplateColumns: '1fr 2fr auto', gap: 8, alignItems: 'center' }}>
                <input className="input" placeholder="Feature Title" value={item.title} onChange={(e) => updateHighlight(idx, 'title', e.target.value)} />
                <input className="input" placeholder="Feature Description" value={item.desc} onChange={(e) => updateHighlight(idx, 'desc', e.target.value)} />
                <button type="button" className="btn btn-outline" style={{ padding: '6px 9px', fontSize: 12 }} onClick={() => removeHighlight(idx)}>✕</button>
              </div>
            ))}
          </div>
        </div>

        {/* 5. Optional Custom CSS */}
        <div style={{ padding: 14, borderRadius: 10, border: '1px solid var(--slate-200)' }}>
          <strong style={{ fontSize: 13, display: 'block', marginBottom: 6 }}>5. Custom White-Label CSS (Optional)</strong>
          <textarea
            className="input"
            rows={3}
            style={{ fontFamily: 'monospace', fontSize: 12 }}
            placeholder="/* Optional CSS overrides e.g. .auth-card { border-radius: 20px; } */"
            value={form.custom_css}
            onChange={(e) => setForm({ ...form, custom_css: e.target.value })}
          />
        </div>
      </div>
    </div>
  );
}
