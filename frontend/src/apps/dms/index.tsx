import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function DmsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [title, setTitle] = useState(''); const [folder, setFolder] = useState('Contracts'); const [classification, setClassification] = useState('confidential');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'dms'],
    queryFn: () => apiRequest<{ data: Array<{ id: number; doc_code: string; title: string; folder: string; classification: string; version: string; signature_status: string }> }>('/api/v1/dms/documents', { context: ctx }),
  });

  const addDoc = useMutation({
    mutationFn: () => apiRequest('/api/v1/dms/documents', { method: 'POST', context: ctx, body: { title, folder, classification } }),
    onSuccess: () => { setTitle(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'dms'] }); },
  });

  const signDoc = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/dms/documents/${id}/sign`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'dms'] }),
  });

  const bumpVersion = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/dms/documents/${id}/version`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'dms'] }),
  });

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Document Management (DMS) & E-Sign</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Versioned document vault, security classification, and digital signature workflows.</p></div></div>
      <div className="card">
        <form onSubmit={(e) => { e.preventDefault(); addDoc.mutate(); }} className="grid-3">
          <div><label className="label">Document Title</label><input className="input" placeholder="Master Service Agreement 2026" value={title} onChange={(e) => setTitle(e.target.value)} required /></div>
          <div><label className="label">Folder</label><input className="input" value={folder} onChange={(e) => setFolder(e.target.value)} required /></div>
          <div>
            <label className="label">Classification</label>
            <select className="select" value={classification} onChange={(e) => setClassification(e.target.value)}>
              <option value="public">Public</option><option value="internal">Internal</option><option value="confidential">Confidential</option><option value="restricted">Restricted</option>
            </select>
          </div>
          <div><button className="btn btn-teal" type="submit">Register Document</button></div>
        </form>
      </div>
      <div className="card">
        <table className="table"><thead><tr><th>Doc #</th><th>Title</th><th>Folder</th><th>Classification</th><th>Version</th><th>E-Sign</th><th>Action</th></tr></thead><tbody>
          {(q.data?.data ?? []).map((d) => (
            <tr key={d.id}><td><strong>{d.doc_code}</strong></td><td>{d.title}</td><td>{d.folder}</td><td style={{ textTransform: 'uppercase', fontSize: 11 }}>{d.classification}</td><td>{d.version}</td><td><span className={`badge ${d.signature_status === 'signed' ? 'badge-active' : 'badge-warn'}`}>{d.signature_status}</span></td><td><div style={{ display: 'flex', gap: 6 }}>{d.signature_status !== 'signed' && <button className="btn btn-primary" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => signDoc.mutate(d.id)}>E-Sign</button>}<button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => bumpVersion.mutate(d.id)}>New Version</button></div></td></tr>
          ))}
        </tbody></table>
      </div>
    </div>
  );
}
