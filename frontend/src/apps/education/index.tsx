import { useEffect, useState } from 'react';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Student { id: number; student_code: string; full_name: string; program: string; semester: number; gpa: string; status: string; }
interface Course { id: number; course_code: string; title: string; instructor: string; credits: number; enrolled_count: number; }
interface Fee { id: number; invoice_no: string; student_id: number; student_code?: string; student_name?: string; term: string; amount: string | number; status: string; }
interface Exam { id: number; exam_code: string; student_id: number; student_code?: string; student_name?: string; course_code: string; score: number; grade: string; status: string; }
interface Overview { students: Student[]; courses: Course[]; fees: Fee[]; exams?: Exam[]; kpis: { enrolled_students: number; active_courses: number; fees_collected: number; fees_due: number; exams_graded?: number }; }

export default function EducationApp({ tenantId, companyId }: ProductAppProps) {
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'students' | 'courses' | 'fees' | 'exams'>('students');
  const [data, setData] = useState<Overview>({ students: [], courses: [], fees: [], exams: [], kpis: { enrolled_students: 0, active_courses: 0, fees_collected: 0, fees_due: 0, exams_graded: 0 } });
  const [msg, setMsg] = useState<string | null>(null);

  const [sName, setSName] = useState('');
  const [sProg, setSProg] = useState('B.Tech Computer Science');
  const [sSem, setSSem] = useState('1');

  const [cCode, setCCode] = useState('');
  const [cTitle, setCTitle] = useState('');
  const [cInst, setCInst] = useState('');
  const [cCredits, setCCredits] = useState('3');

  const [fStudentId, setFStudentId] = useState('');
  const [fTerm, setFTerm] = useState('Fall 2026');
  const [fAmount, setFAmount] = useState('2500');
  const [exStudentId, setExStudentId] = useState('');
  const [exCourse, setExCourse] = useState('CS-301');
  const [exScore, setExScore] = useState('88');

  const load = async () => {
    const res = await apiRequest<Overview>('/api/v1/education/overview', { context: ctx });
    setData(res);
    if (!fStudentId && res.students.length > 0) setFStudentId(String(res.students[0].id));
    if (!exStudentId && res.students.length > 0) setExStudentId(String(res.students[0].id));
  };

  useEffect(() => { load().catch(() => {}); }, [companyId]);

  const addStudent = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!sName.trim()) return;
    await apiRequest('/api/v1/education/students', {
      method: 'POST',
      context: ctx,
      body: { full_name: sName, program: sProg, semester: Number(sSem) },
    });
    setSName('');
    setMsg('Student enrolled in SIS.');
    await load();
  };

  const addCourse = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!cCode.trim() || !cTitle.trim() || !cInst.trim()) return;
    await apiRequest('/api/v1/education/courses', {
      method: 'POST',
      context: ctx,
      body: { course_code: cCode, title: cTitle, instructor: cInst, credits: Number(cCredits) },
    });
    setCCode(''); setCTitle(''); setCInst('');
    setMsg('Course added to catalog.');
    await load();
  };

  const enrollCourse = async (id: number) => {
    await apiRequest(`/api/v1/education/courses/${id}/enroll`, { method: 'POST', context: ctx });
    setMsg('Course enrollment incremented.');
    await load();
  };

  const addFee = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!fStudentId) return;
    await apiRequest('/api/v1/education/fees', {
      method: 'POST',
      context: ctx,
      body: { student_id: Number(fStudentId), term: fTerm, amount: Number(fAmount) },
    });
    setMsg('Tuition fee invoice generated.');
    await load();
  };

  const payFee = async (id: number) => {
    await apiRequest(`/api/v1/education/fees/${id}/pay`, { method: 'POST', context: ctx });
    setMsg('Tuition fee marked paid.');
    await load();
  };

  const addExam = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!exStudentId || !exCourse.trim()) return;
    await apiRequest('/api/v1/education/exams', {
      method: 'POST', context: ctx,
      body: { student_id: Number(exStudentId), course_code: exCourse, score: Number(exScore) },
    });
    setMsg('Exam grade recorded on transcript.');
    await load();
  };

  const exportCsv = () => {
    const rows = [
      ['Code', 'Student', 'Program', 'Semester', 'GPA', 'Status'],
      ...data.students.map((s) => [s.student_code, s.full_name, s.program, String(s.semester), s.gpa, s.status]),
    ];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'boltoni-education-students.csv';
    a.click();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Education, Campus & SIS</h2>
          <p className="text-sm text-slate-500">Student information system, course catalog enrollment, and tuition fee collection.</p>
        </div>
        <button onClick={exportCsv} className="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
          Export Roster CSV
        </button>
      </div>

      {msg && <div className="px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{msg}</div>}

      <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Enrolled Students</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.enrolled_students}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Active Courses</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.active_courses}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Tuition Collected</div>
          <div className="text-2xl font-bold text-emerald-600 mt-1">${data.kpis.fees_collected.toLocaleString()}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Tuition Due</div>
          <div className="text-2xl font-bold text-rose-600 mt-1">${data.kpis.fees_due.toLocaleString()}</div>
        </div>
      </div>

      <div className="flex gap-2 border-b border-slate-200 pb-2">
        {(['students', 'courses', 'fees', 'exams'] as const).map((t) => (
          <button
            key={t}
            onClick={() => setTab(t)}
            className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold capitalize ${tab === t ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}
          >
            {t === 'students' ? 'Students' : t === 'courses' ? 'Courses & Enrollment' : t === 'fees' ? 'Tuition Fees' : 'Exams & Transcripts'}
          </button>
        ))}
      </div>

      {tab === 'students' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addStudent} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Admit Student</h3>
            <input value={sName} onChange={(e) => setSName(e.target.value)} placeholder="Student full name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={sProg} onChange={(e) => setSProg(e.target.value)} placeholder="Degree / Program" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <input type="number" min={1} max={12} value={sSem} onChange={(e) => setSSem(e.target.value)} placeholder="Semester" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Enroll Student</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">ID</th><th className="p-3">Student</th><th className="p-3">Program</th><th className="p-3">Sem</th><th className="p-3">GPA</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.students.map((s) => (
                  <tr key={s.id}>
                    <td className="p-3 font-mono text-xs">{s.student_code}</td>
                    <td className="p-3 font-medium text-slate-900">{s.full_name}</td>
                    <td className="p-3 text-slate-600">{s.program}</td>
                    <td className="p-3">{s.semester}</td>
                    <td className="p-3 font-semibold">{s.gpa}</td>
                  </tr>
                ))}
                {data.students.length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No students enrolled yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'courses' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addCourse} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Create Course</h3>
            <input value={cCode} onChange={(e) => setCCode(e.target.value)} placeholder="Course code (e.g. CS-301)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={cTitle} onChange={(e) => setCTitle(e.target.value)} placeholder="Course title" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={cInst} onChange={(e) => setCInst(e.target.value)} placeholder="Instructor" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input type="number" min={1} max={8} value={cCredits} onChange={(e) => setCCredits(e.target.value)} placeholder="Credits" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Add Course</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Code</th><th className="p-3">Title</th><th className="p-3">Instructor</th><th className="p-3">Enrolled</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.courses.map((c) => (
                  <tr key={c.id}>
                    <td className="p-3 font-mono text-xs">{c.course_code}</td>
                    <td className="p-3 font-medium">{c.title} ({c.credits} cr)</td>
                    <td className="p-3 text-slate-600">{c.instructor}</td>
                    <td className="p-3 font-semibold">{c.enrolled_count}</td>
                    <td className="p-3"><button onClick={() => enrollCourse(c.id)} className="px-2.5 py-1 text-xs rounded bg-slate-900 text-white">+1 Enroll</button></td>
                  </tr>
                ))}
                {data.courses.length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No courses created yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'fees' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addFee} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Generate Tuition Invoice</h3>
            <select value={fStudentId} onChange={(e) => setFStudentId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select student...</option>
              {data.students.map((s) => <option key={s.id} value={s.id}>{s.student_code} — {s.full_name}</option>)}
            </select>
            <input value={fTerm} onChange={(e) => setFTerm(e.target.value)} placeholder="Academic term" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <input type="number" step="0.01" value={fAmount} onChange={(e) => setFAmount(e.target.value)} placeholder="Amount" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Issue Fee Invoice</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Invoice</th><th className="p-3">Student</th><th className="p-3">Term</th><th className="p-3">Amount</th><th className="p-3">Status</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.fees.map((f) => (
                  <tr key={f.id}>
                    <td className="p-3 font-mono text-xs">{f.invoice_no}</td>
                    <td className="p-3 font-medium">{f.student_name || `#${f.student_id}`}</td>
                    <td className="p-3 text-slate-600">{f.term}</td>
                    <td className="p-3 font-semibold">${Number(f.amount).toLocaleString()}</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${f.status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{f.status}</span></td>
                    <td className="p-3">
                      {f.status !== 'paid' && <button onClick={() => payFee(f.id)} className="px-2.5 py-1 text-xs rounded bg-emerald-600 text-white font-semibold">Mark Paid</button>}
                    </td>
                  </tr>
                ))}
                {data.fees.length === 0 && <tr><td colSpan={6} className="p-6 text-center text-slate-400">No tuition invoices yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'exams' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addExam} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Record Exam Score</h3>
            <select value={exStudentId} onChange={(e) => setExStudentId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select student...</option>
              {data.students.map((s) => <option key={s.id} value={s.id}>{s.student_code} — {s.full_name}</option>)}
            </select>
            <input value={exCourse} onChange={(e) => setExCourse(e.target.value)} placeholder="Course code (e.g. CS-301)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input type="number" min={0} max={100} value={exScore} onChange={(e) => setExScore(e.target.value)} placeholder="Score (0–100)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Post Grade</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Exam #</th><th className="p-3">Student</th><th className="p-3">Course</th><th className="p-3">Score</th><th className="p-3">Grade</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(data.exams ?? []).map((ex) => (
                  <tr key={ex.id}>
                    <td className="p-3 font-mono text-xs">{ex.exam_code}</td>
                    <td className="p-3 font-medium">{ex.student_name || `#${ex.student_id}`}</td>
                    <td className="p-3 font-mono text-xs">{ex.course_code}</td>
                    <td className="p-3 font-semibold">{ex.score}%</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${ex.status === 'passed' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'}`}>{ex.grade} ({ex.status})</span></td>
                  </tr>
                ))}
                {(data.exams ?? []).length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No exam grades recorded yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
