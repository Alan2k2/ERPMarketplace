import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import { exportToCsv } from '../../lib/exportCsv';
import type { ProductAppProps } from '../../appRegistry';

export default function KnowledgeApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [search, setSearch] = useState('');
  const [title, setTitle] = useState('');
  const [category, setCategory] = useState('SOP');
  const [body, setBody] = useState('');
  const [postTitle, setPostTitle] = useState('');
  const [postMsg, setPostMsg] = useState('');

  const articlesQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'kb-articles'],
    queryFn: () =>
      apiRequest<{
        data: Array<{ id: number; title: string; category: string; version: string; body: string; status: string; ack_count: number }>;
        kpis: { total_articles: number; published: number; drafts: number; total_acks: number };
      }>('/api/v1/knowledge/articles', { context: ctx }),
  });

  const postsQ = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'kb-posts'],
    queryFn: () =>
      apiRequest<{ data: Array<{ id: number; title: string; author: string; message: string; is_pinned: boolean; created_at: string }> }>(
        '/api/v1/knowledge/posts',
        { context: ctx },
      ),
  });

  const invArt = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'kb-articles'] });
  const invPost = () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'kb-posts'] });

  const addArticle = useMutation({
    mutationFn: () => apiRequest('/api/v1/knowledge/articles', { method: 'POST', context: ctx, body: { title, category, body } }),
    onSuccess: () => { setTitle(''); setBody(''); invArt(); },
  });

  const togglePublish = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/knowledge/articles/${id}/publish`, { method: 'POST', context: ctx }),
    onSuccess: invArt,
  });

  const bumpVer = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/knowledge/articles/${id}/version`, { method: 'POST', context: ctx }),
    onSuccess: invArt,
  });

  const ackArticle = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/knowledge/articles/${id}/acknowledge`, { method: 'POST', context: ctx }),
    onSuccess: invArt,
  });

  const addPost = useMutation({
    mutationFn: () => apiRequest('/api/v1/knowledge/posts', { method: 'POST', context: ctx, body: { title: postTitle, message: postMsg } }),
    onSuccess: () => { setPostTitle(''); setPostMsg(''); invPost(); },
  });

  const togglePin = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/knowledge/posts/${id}/pin`, { method: 'POST', context: ctx }),
    onSuccess: invPost,
  });

  const delPost = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/knowledge/posts/${id}`, { method: 'DELETE', context: ctx }),
    onSuccess: invPost,
  });

  const kpis = articlesQ.data?.kpis;
  const articles = (articlesQ.data?.data ?? []).filter((a) => !search || a.title.toLowerCase().includes(search.toLowerCase()) || a.category.toLowerCase().includes(search.toLowerCase()));

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Enterprise Knowledge Base (SOPs / Wiki) & Intranet</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Versioned SOPs with employee read-acknowledgements, plus pinned company-wide intranet announcements.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 8 }}>
          <input className="input" style={{ width: 220 }} placeholder="Search SOPs & Wiki..." value={search} onChange={(e) => setSearch(e.target.value)} />
          <button className="btn btn-outline" onClick={() => exportToCsv('knowledge-articles.csv', articles)}>Export CSV</button>
        </div>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Total SOP / Wiki Articles</div><div className="kpi-value">{kpis?.total_articles ?? 0}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Published Guides</div><div className="kpi-value">{kpis?.published ?? 0}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">SOP Read Acknowledgements</div><div className="kpi-value">{kpis?.total_acks ?? 0}</div></div>
      </div>

      <div className="grid-2">
        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>SOPs & Wiki Articles</h3>
          <form onSubmit={(e) => { e.preventDefault(); addArticle.mutate(); }} style={{ display: 'grid', gap: 8, marginBottom: 14 }}>
            <div className="grid-2">
              <input className="input" placeholder="Article / SOP Title" value={title} onChange={(e) => setTitle(e.target.value)} required />
              <select className="select" value={category} onChange={(e) => setCategory(e.target.value)}>
                <option value="SOP">Standard Operating Procedure</option>
                <option value="IT Playbook">IT Playbook</option>
                <option value="HR Policy">HR Policy</option>
                <option value="Safety Manual">Safety Manual</option>
              </select>
            </div>
            <input className="input" placeholder="Procedure summary / markdown content..." value={body} onChange={(e) => setBody(e.target.value)} required />
            <button className="btn btn-teal" type="submit">Create Wiki Article</button>
          </form>
          <table className="table">
            <thead><tr><th>Title</th><th>Ver</th><th>Acks</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              {articles.map((a) => (
                <tr key={a.id}>
                  <td><strong>{a.title}</strong><div style={{ fontSize: 11.5, color: 'var(--slate-500)' }}>{a.category}</div></td>
                  <td><code>{a.version}</code></td>
                  <td><span className="badge badge-muted">{a.ack_count} read</span></td>
                  <td><span className={`badge ${a.status === 'PUBLISHED' ? 'badge-active' : 'badge-warn'}`}>{a.status}</span></td>
                  <td>
                    <div style={{ display: 'flex', gap: 5, flexWrap: 'wrap' }}>
                      <button className="btn btn-primary" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => togglePublish.mutate(a.id)}>{a.status === 'PUBLISHED' ? 'Archive' : 'Publish'}</button>
                      <button className="btn btn-outline" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => bumpVer.mutate(a.id)}>+0.1</button>
                      <button className="btn btn-teal" style={{ padding: '3px 7px', fontSize: 11 }} onClick={() => ackArticle.mutate(a.id)}>Ack Read</button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="card">
          <h3 className="card-title" style={{ marginBottom: 12 }}>Company Intranet Feed</h3>
          <form onSubmit={(e) => { e.preventDefault(); addPost.mutate(); }} style={{ display: 'grid', gap: 8, marginBottom: 14 }}>
            <input className="input" placeholder="Announcement Headline" value={postTitle} onChange={(e) => setPostTitle(e.target.value)} required />
            <input className="input" placeholder="Message to team..." value={postMsg} onChange={(e) => setPostMsg(e.target.value)} required />
            <button className="btn btn-primary" type="submit">Post to Intranet</button>
          </form>
          <div style={{ display: 'grid', gap: 10 }}>
            {(postsQ.data?.data ?? []).map((p) => (
              <div key={p.id} style={{ padding: 12, borderRadius: 10, border: p.is_pinned ? '1.5px solid var(--brand-600)' : '1px solid var(--slate-200)', background: 'var(--slate-50)' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                  <strong>{p.is_pinned ? '📌 ' : ''}{p.title}</strong>
                  <div style={{ display: 'flex', gap: 6 }}>
                    <button className="btn btn-outline" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => togglePin.mutate(p.id)}>{p.is_pinned ? 'Unpin' : 'Pin'}</button>
                    <button className="btn btn-danger" style={{ padding: '2px 8px', fontSize: 11 }} onClick={() => delPost.mutate(p.id)}>Delete</button>
                  </div>
                </div>
                <div style={{ fontSize: 12, color: 'var(--slate-500)', margin: '2px 0 6px' }}>By {p.author}</div>
                <p style={{ margin: 0, fontSize: 13 }}>{p.message}</p>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
