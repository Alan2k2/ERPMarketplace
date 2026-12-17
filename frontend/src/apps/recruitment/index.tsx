import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

const STAGES = ['applied', 'interview', 'offer', 'hired'];

export default function RecruitmentApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'ats' | 'vacancies' | 'lms'>('ats');
  const [candName, setCandName] = useState(''); const [roleApp, setRoleApp] = useState('');
  const [vacTitle, setVacTitle] = useState(''); const [vacDept, setVacDept] = useState('Engineering');
  const [crsTitle, setCrsTitle] = useState(''); const [crsCat, setCrsCat] = useState('Compliance');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'],
    queryFn: () => apiRequest<{
      vacancies: Array<{ id: number; title: string; department: string; openings: number; status: string }>;
      applicants: Array<{ id: number; candidate_name: string; role_applied: string; stage: string }>;
      courses: Array<{ id: number; title: string; category: string; duration_hours: number; enrolled_count: number }>;
    }>('/api/v1/recruitment/overview', { context: ctx }),
  });

  const addApp = useMutation({
    mutationFn: () => apiRequest('/api/v1/recruitment/applicants', { method: 'POST', context: ctx, body: { candidate_name: candName, role_applied: roleApp } }),
    onSuccess: () => { setCandName(''); setRoleApp(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'] }); },
  });

  const moveStage = useMutation({
    mutationFn: ({ id, stage }: { id: number; stage: string }) => apiRequest(`/api/v1/recruitment/applicants/${id}/stage`, { method: 'POST', context: ctx, body: { stage } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'] }),
  });

  const addVac = useMutation({
    mutationFn: () => apiRequest('/api/v1/recruitment/vacancies', { method: 'POST', context: ctx, body: { title: vacTitle, department: vacDept } }),
    onSuccess: () => { setVacTitle(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'] }); },
  });

  const addCrs = useMutation({
    mutationFn: () => apiRequest('/api/v1/recruitment/courses', { method: 'POST', context: ctx, body: { title: crsTitle, category: crsCat } }),
    onSuccess: () => { setCrsTitle(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'] }); },
  });

  const enrollCrs = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/recruitment/courses/${id}/enroll`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'recruitment'] }),
  });

  const applicants = q.data?.applicants ?? [];
  const vacancies = q.data?.vacancies ?? [];
  const courses = q.data?.courses ?? [];

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Recruitment (ATS) & Learning (LMS)</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Applicant tracking pipeline, job requisitions, and corporate training courses.</p></div></div>
      <div className="tabs">
        <button className={`tab-btn ${tab === 'ats' ? 'active' : ''}`} onClick={() => setTab('ats')}>ATS Pipeline ({applicants.length})</button>
        <button className={`tab-btn ${tab === 'vacancies' ? 'active' : ''}`} onClick={() => setTab('vacancies')}>Open Vacancies ({vacancies.length})</button>
        <button className={`tab-btn ${tab === 'lms' ? 'active' : ''}`} onClick={() => setTab('lms')}>LMS Courses ({courses.length})</button>
      </div>
      {tab === 'ats' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addApp.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Candidate Name</label><input className="input" value={candName} onChange={(e) => setCandName(e.target.value)} required /></div>
            <div><label className="label">Role Applied</label><input className="input" placeholder="Senior Laravel Engineer" value={roleApp} onChange={(e) => setRoleApp(e.target.value)} required /></div>
            <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Add Candidate</button></div>
          </form>
          <table className="table"><thead><tr><th>Candidate</th><th>Role</th><th>Stage</th><th>Advance</th></tr></thead><tbody>
            {applicants.map((a) => {
              const next = STAGES[STAGES.indexOf(a.stage) + 1];
              return <tr key={a.id}><td><strong>{a.candidate_name}</strong></td><td>{a.role_applied}</td><td><span className={`badge ${a.stage === 'hired' ? 'badge-active' : 'badge-warn'}`}>{a.stage}</span></td><td>{next && <button className="btn btn-primary" onClick={() => moveStage.mutate({ id: a.id, stage: next })}>Move to {next} →</button>}</td></tr>;
            })}
          </tbody></table>
        </div>
      )}
      {tab === 'vacancies' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addVac.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Job Title</label><input className="input" value={vacTitle} onChange={(e) => setVacTitle(e.target.value)} required /></div>
            <div><label className="label">Department</label><input className="input" value={vacDept} onChange={(e) => setVacDept(e.target.value)} required /></div>
            <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Publish Vacancy</button></div>
          </form>
          <table className="table"><thead><tr><th>Title</th><th>Department</th><th>Openings</th><th>Status</th></tr></thead><tbody>
            {vacancies.map((v) => <tr key={v.id}><td><strong>{v.title}</strong></td><td>{v.department}</td><td>{v.openings}</td><td><span className="badge badge-active">{v.status}</span></td></tr>)}
          </tbody></table>
        </div>
      )}
      {tab === 'lms' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addCrs.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Course Title</label><input className="input" placeholder="OWASP Security Essentials" value={crsTitle} onChange={(e) => setCrsTitle(e.target.value)} required /></div>
            <div><label className="label">Category</label><input className="input" value={crsCat} onChange={(e) => setCrsCat(e.target.value)} required /></div>
            <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Add Course</button></div>
          </form>
          <table className="table"><thead><tr><th>Course</th><th>Category</th><th>Duration</th><th>Enrolled</th><th>Action</th></tr></thead><tbody>
            {courses.map((c) => <tr key={c.id}><td><strong>{c.title}</strong></td><td>{c.category}</td><td>{c.duration_hours}h</td><td>{c.enrolled_count}</td><td><button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => enrollCrs.mutate(c.id)}>+1 Enroll</button></td></tr>)}
          </tbody></table>
        </div>
      )}
    </div>
  );
}
