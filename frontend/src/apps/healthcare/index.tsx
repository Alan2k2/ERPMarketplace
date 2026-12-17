import { useEffect, useState } from 'react';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Patient { id: number; mrn_code: string; full_name: string; blood_group: string; phone?: string; insurance_provider: string; status: string; }
interface Appointment { id: number; appt_code: string; patient_id: number; mrn_code?: string; patient_name?: string; doctor_name: string; department: string; scheduled_date: string; status: string; }
interface Prescription { id: number; rx_number: string; patient_id: number; mrn_code?: string; patient_name?: string; doctor_name: string; medication: string; dosage: string; status: string; }
interface LabOrder { id: number; lab_code: string; patient_id: number; mrn_code?: string; patient_name?: string; test_name: string; specimen: string; result_summary?: string | null; status: string; }
interface Overview { patients: Patient[]; appointments: Appointment[]; prescriptions: Prescription[]; labs?: LabOrder[]; kpis: { total_patients: number; scheduled_appts: number; pending_rx: number; pending_labs?: number }; }

export default function HealthcareApp({ tenantId, companyId }: ProductAppProps) {
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'patients' | 'appointments' | 'pharmacy' | 'labs'>('patients');
  const [data, setData] = useState<Overview>({ patients: [], appointments: [], prescriptions: [], labs: [], kpis: { total_patients: 0, scheduled_appts: 0, pending_rx: 0, pending_labs: 0 } });
  const [msg, setMsg] = useState<string | null>(null);

  const [pName, setPName] = useState('');
  const [pBlood, setPBlood] = useState('O+');
  const [pPhone, setPPhone] = useState('');
  const [pIns, setPIns] = useState('Self-Pay');

  const [aPatientId, setAPatientId] = useState('');
  const [aDoctor, setADoctor] = useState('');
  const [aDept, setADept] = useState('General Medicine');
  const [aDate, setADate] = useState(new Date().toISOString().slice(0, 10));

  const [rxPatientId, setRxPatientId] = useState('');
  const [rxDoctor, setRxDoctor] = useState('');
  const [rxMed, setRxMed] = useState('');
  const [rxDosage, setRxDosage] = useState('1 tab BD x 5 days');
  const [labPatientId, setLabPatientId] = useState('');
  const [labTest, setLabTest] = useState('');
  const [labSpec, setLabSpec] = useState('Blood');

  const load = async () => {
    const res = await apiRequest<Overview>('/api/v1/healthcare/overview', { context: ctx });
    setData(res);
    if (!aPatientId && res.patients.length > 0) setAPatientId(String(res.patients[0].id));
    if (!rxPatientId && res.patients.length > 0) setRxPatientId(String(res.patients[0].id));
    if (!labPatientId && res.patients.length > 0) setLabPatientId(String(res.patients[0].id));
  };

  useEffect(() => { load().catch(() => {}); }, [companyId]);

  const addPatient = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!pName.trim()) return;
    await apiRequest('/api/v1/healthcare/patients', {
      method: 'POST',
      context: ctx,
      body: { full_name: pName, blood_group: pBlood, phone: pPhone || null, insurance_provider: pIns },
    });
    setPName(''); setPPhone('');
    setMsg('Patient registered with MRN.');
    await load();
  };

  const addAppointment = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!aPatientId || !aDoctor.trim()) return;
    await apiRequest('/api/v1/healthcare/appointments', {
      method: 'POST',
      context: ctx,
      body: { patient_id: Number(aPatientId), doctor_name: aDoctor, department: aDept, scheduled_date: aDate },
    });
    setADoctor('');
    setMsg('OPD appointment scheduled.');
    await load();
  };

  const setApptStatus = async (id: number, status: string) => {
    await apiRequest(`/api/v1/healthcare/appointments/${id}/status`, { method: 'POST', context: ctx, body: { status } });
    setMsg(`Appointment marked ${status}.`);
    await load();
  };

  const addPrescription = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!rxPatientId || !rxDoctor.trim() || !rxMed.trim()) return;
    await apiRequest('/api/v1/healthcare/prescriptions', {
      method: 'POST',
      context: ctx,
      body: { patient_id: Number(rxPatientId), doctor_name: rxDoctor, medication: rxMed, dosage: rxDosage },
    });
    setRxMed('');
    setMsg('Prescription issued.');
    await load();
  };

  const dispense = async (id: number) => {
    await apiRequest(`/api/v1/healthcare/prescriptions/${id}/dispense`, { method: 'POST', context: ctx });
    setMsg('Prescription dispensed by pharmacy.');
    await load();
  };

  const addLabOrder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!labPatientId || !labTest.trim()) return;
    await apiRequest('/api/v1/healthcare/labs', {
      method: 'POST', context: ctx,
      body: { patient_id: Number(labPatientId), test_name: labTest, specimen: labSpec },
    });
    setLabTest('');
    setMsg('Diagnostic lab order placed.');
    await load();
  };

  const completeLab = async (id: number, status: 'completed' | 'critical_alert') => {
    await apiRequest(`/api/v1/healthcare/labs/${id}/result`, {
      method: 'POST', context: ctx,
      body: { result_summary: status === 'critical_alert' ? 'Abnormal value — physician notified' : 'Within normal reference range', status },
    });
    setMsg(`Lab result recorded (${status}).`);
    await load();
  };

  const exportCsv = () => {
    const rows = [
      ['MRN', 'Patient', 'Blood Group', 'Insurance', 'Status'],
      ...data.patients.map((p) => [p.mrn_code, p.full_name, p.blood_group, p.insurance_provider, p.status]),
    ];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'boltoni-healthcare-patients.csv';
    a.click();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Healthcare, Clinic & EMR</h2>
          <p className="text-sm text-slate-500">Patient MRN registry, OPD doctor scheduling, and pharmacy prescription dispensing.</p>
        </div>
        <button onClick={exportCsv} className="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
          Export Patients CSV
        </button>
      </div>

      {msg && <div className="px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{msg}</div>}

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Registered Patients</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.total_patients}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Active OPD Appointments</div>
          <div className="text-2xl font-bold text-slate-900 mt-1">{data.kpis.scheduled_appts}</div>
        </div>
        <div className="bg-white rounded-2xl border border-slate-200/80 p-4">
          <div className="text-xs font-semibold uppercase text-slate-500">Pending Pharmacy Rx</div>
          <div className="text-2xl font-bold text-rose-600 mt-1">{data.kpis.pending_rx}</div>
        </div>
      </div>

      <div className="flex gap-2 border-b border-slate-200 pb-2">
        {(['patients', 'appointments', 'pharmacy', 'labs'] as const).map((t) => (
          <button
            key={t}
            onClick={() => setTab(t)}
            className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold capitalize ${tab === t ? 'bg-[#E00000] text-white' : 'bg-white text-slate-600 border border-slate-200'}`}
          >
            {t === 'patients' ? 'Patient Registry' : t === 'appointments' ? 'OPD Appointments' : t === 'pharmacy' ? 'Pharmacy Rx' : 'Lab & Diagnostics'}
          </button>
        ))}
      </div>

      {tab === 'patients' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addPatient} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Register Patient</h3>
            <input value={pName} onChange={(e) => setPName(e.target.value)} placeholder="Patient full name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <div className="grid grid-cols-2 gap-2">
              <select value={pBlood} onChange={(e) => setPBlood(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
                {['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'].map((b) => <option key={b}>{b}</option>)}
              </select>
              <input value={pPhone} onChange={(e) => setPPhone(e.target.value)} placeholder="Phone" className="px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            </div>
            <input value={pIns} onChange={(e) => setPIns(e.target.value)} placeholder="Insurance provider" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Register Patient</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">MRN</th><th className="p-3">Patient</th><th className="p-3">Blood</th><th className="p-3">Insurance</th><th className="p-3">Status</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.patients.map((p) => (
                  <tr key={p.id}>
                    <td className="p-3 font-mono text-xs font-semibold text-slate-700">{p.mrn_code}</td>
                    <td className="p-3 font-medium text-slate-900">{p.full_name}</td>
                    <td className="p-3">{p.blood_group}</td>
                    <td className="p-3 text-slate-600">{p.insurance_provider}</td>
                    <td className="p-3"><span className="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">{p.status}</span></td>
                  </tr>
                ))}
                {data.patients.length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No patients registered yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'appointments' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addAppointment} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Schedule OPD Appointment</h3>
            <select value={aPatientId} onChange={(e) => setAPatientId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select patient...</option>
              {data.patients.map((p) => <option key={p.id} value={p.id}>{p.mrn_code} — {p.full_name}</option>)}
            </select>
            <input value={aDoctor} onChange={(e) => setADoctor(e.target.value)} placeholder="Doctor name (e.g. Dr. Mehta)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={aDept} onChange={(e) => setADept(e.target.value)} placeholder="Department" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <input type="date" value={aDate} onChange={(e) => setADate(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Book Appointment</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Code</th><th className="p-3">Patient</th><th className="p-3">Doctor / Dept</th><th className="p-3">Status</th><th className="p-3">Actions</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.appointments.map((a) => (
                  <tr key={a.id}>
                    <td className="p-3 font-mono text-xs">{a.appt_code}</td>
                    <td className="p-3 font-medium">{a.patient_name || `#${a.patient_id}`}</td>
                    <td className="p-3 text-slate-600">{a.doctor_name} · {a.department}</td>
                    <td className="p-3"><span className="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{a.status}</span></td>
                    <td className="p-3 space-x-1">
                      {a.status === 'scheduled' && <button onClick={() => setApptStatus(a.id, 'checked_in')} className="px-2 py-1 text-xs rounded bg-blue-600 text-white">Check-In</button>}
                      {a.status !== 'completed' && <button onClick={() => setApptStatus(a.id, 'completed')} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Complete</button>}
                    </td>
                  </tr>
                ))}
                {data.appointments.length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No appointments scheduled.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'pharmacy' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addPrescription} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Issue Prescription</h3>
            <select value={rxPatientId} onChange={(e) => setRxPatientId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select patient...</option>
              {data.patients.map((p) => <option key={p.id} value={p.id}>{p.mrn_code} — {p.full_name}</option>)}
            </select>
            <input value={rxDoctor} onChange={(e) => setRxDoctor(e.target.value)} placeholder="Prescribing doctor" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={rxMed} onChange={(e) => setRxMed(e.target.value)} placeholder="Medication name" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={rxDosage} onChange={(e) => setRxDosage(e.target.value)} placeholder="Dosage instructions" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Issue Rx</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Rx #</th><th className="p-3">Patient</th><th className="p-3">Medication</th><th className="p-3">Status</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.prescriptions.map((r) => (
                  <tr key={r.id}>
                    <td className="p-3 font-mono text-xs">{r.rx_number}</td>
                    <td className="p-3 font-medium">{r.patient_name || `#${r.patient_id}`}</td>
                    <td className="p-3 text-slate-600">{r.medication} ({r.dosage})</td>
                    <td className="p-3"><span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${r.status === 'dispensed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>{r.status}</span></td>
                    <td className="p-3">
                      {r.status !== 'dispensed' && <button onClick={() => dispense(r.id)} className="px-2.5 py-1 text-xs rounded bg-emerald-600 text-white font-semibold">Dispense</button>}
                    </td>
                  </tr>
                ))}
                {data.prescriptions.length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No prescriptions issued.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'labs' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <form onSubmit={addLabOrder} className="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3">
            <h3 className="font-semibold text-slate-900 text-sm">Order Lab / Diagnostic Test</h3>
            <select value={labPatientId} onChange={(e) => setLabPatientId(e.target.value)} className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required>
              <option value="">Select patient...</option>
              {data.patients.map((p) => <option key={p.id} value={p.id}>{p.mrn_code} — {p.full_name}</option>)}
            </select>
            <input value={labTest} onChange={(e) => setLabTest(e.target.value)} placeholder="Test (e.g. Complete Blood Count, MRI)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" required />
            <input value={labSpec} onChange={(e) => setLabSpec(e.target.value)} placeholder="Specimen (Blood / Urine / Imaging)" className="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" />
            <button type="submit" className="w-full py-2 rounded-lg bg-[#E00000] text-white font-semibold text-sm hover:bg-red-700">Place Lab Order</button>
          </form>
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr><th className="p-3">Lab #</th><th className="p-3">Patient</th><th className="p-3">Test</th><th className="p-3">Result</th><th className="p-3">Action</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(data.labs ?? []).map((l) => (
                  <tr key={l.id}>
                    <td className="p-3 font-mono text-xs">{l.lab_code}</td>
                    <td className="p-3 font-medium">{l.patient_name || `#${l.patient_id}`}</td>
                    <td className="p-3">{l.test_name} ({l.specimen})</td>
                    <td className="p-3 text-xs text-slate-600">{l.result_summary || l.status}</td>
                    <td className="p-3 space-x-1">
                      {l.status === 'ordered' && (
                        <>
                          <button onClick={() => completeLab(l.id, 'completed')} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Normal</button>
                          <button onClick={() => completeLab(l.id, 'critical_alert')} className="px-2 py-1 text-xs rounded bg-rose-600 text-white">Critical</button>
                        </>
                      )}
                    </td>
                  </tr>
                ))}
                {(data.labs ?? []).length === 0 && <tr><td colSpan={5} className="p-6 text-center text-slate-400">No lab orders yet.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
