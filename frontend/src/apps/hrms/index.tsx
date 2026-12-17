import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Employee {
  id: number;
  employee_code: string;
  full_name: string;
  email: string | null;
  department: string | null;
  designation: string | null;
  base_monthly_salary: string;
  currency: string;
  status: string;
}

interface Leave {
  id: number;
  leave_type: string;
  start_date: string;
  end_date: string;
  days: string;
  status: string;
  employee: { id: number; employee_code: string; full_name: string } | null;
}

interface PayrollRun {
  id: number;
  period_label: string;
  currency: string;
  total_gross: string;
  total_deductions: string;
  total_net: string;
  status: string;
  lines_count: number;
}

export default function HrmsApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'employees' | 'leaves' | 'payroll'>('employees');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  // Employee form
  const [empCode, setEmpCode] = useState('');
  const [fullName, setFullName] = useState('');
  const [department, setDepartment] = useState('');
  const [salary, setSalary] = useState('');

  // Leave form
  const [leaveEmpId, setLeaveEmpId] = useState('');
  const [leaveType, setLeaveType] = useState('annual');
  const [startDate, setStartDate] = useState(new Date().toISOString().slice(0, 10));
  const [endDate, setEndDate] = useState(new Date().toISOString().slice(0, 10));
  const [leaveDays, setLeaveDays] = useState('1');

  // Payroll form
  const [periodLabel, setPeriodLabel] = useState(new Date().toISOString().slice(0, 7));

  const ctx = { tenantId, companyId };

  const employeesQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'hrms', 'employees'],
    queryFn: () => apiRequest<{ data: Employee[] }>('/api/v1/hrms/employees', { context: ctx }),
  });

  const leavesQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'hrms', 'leaves'],
    queryFn: () => apiRequest<{ data: Leave[] }>('/api/v1/hrms/leaves', { context: ctx }),
  });

  const payrollQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'hrms', 'payroll'],
    queryFn: () => apiRequest<{ data: PayrollRun[] }>('/api/v1/hrms/payroll/runs', { context: ctx }),
  });

  const createEmployee = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/hrms/employees', {
        method: 'POST',
        context: ctx,
        body: {
          employee_code: empCode,
          full_name: fullName,
          department: department || null,
          base_monthly_salary: Number(salary),
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`Employee ${empCode} added.`);
      setEmpCode('');
      setFullName('');
      setDepartment('');
      setSalary('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'hrms'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createLeave = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/hrms/leaves', {
        method: 'POST',
        context: ctx,
        body: {
          employee_id: Number(leaveEmpId),
          leave_type: leaveType,
          start_date: startDate,
          end_date: endDate,
          days: Number(leaveDays),
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Leave request submitted.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'hrms'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const decideLeave = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'approved' | 'rejected' }) =>
      apiRequest(`/api/v1/hrms/leaves/${id}/decide`, {
        method: 'POST',
        context: ctx,
        body: { status },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess('Leave decision recorded.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'hrms'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createPayroll = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/hrms/payroll/runs', {
        method: 'POST',
        context: ctx,
        body: { period_label: periodLabel },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`Payroll run ${periodLabel} drafted.`);
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'hrms'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const approvePayroll = useMutation({
    mutationFn: (id: number) =>
      apiRequest(`/api/v1/hrms/payroll/runs/${id}/approve`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null);
      setSuccess('Payroll run approved and payroll.run.approved.v1 recorded in Outbox.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'hrms'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const dispatchOutbox = useMutation({
    mutationFn: () =>
      apiRequest<{ stats: { dispatched: number } }>('/api/v1/outbox/dispatch', {
        method: 'POST',
        context: ctx,
      }),
    onSuccess: (res) => {
      setError(null);
      setSuccess(`Outbox dispatched: ${res.stats.dispatched} event(s) delivered.`);
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const employees = employeesQuery.data?.data ?? [];
  const leaves = leavesQuery.data?.data ?? [];
  const runs = payrollQuery.data?.data ?? [];

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">HRMS & Payroll</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Employee directory, leaves, and payroll runs emitting <code>payroll.run.approved.v1</code> via transactional Outbox.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => dispatchOutbox.mutate()} disabled={dispatchOutbox.isPending}>
          Dispatch Outbox Events
        </button>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'employees' ? 'active' : ''}`} onClick={() => setTab('employees')}>
          Employees ({employees.length})
        </button>
        <button className={`tab-btn ${tab === 'leaves' ? 'active' : ''}`} onClick={() => setTab('leaves')}>
          Leaves ({leaves.length})
        </button>
        <button className={`tab-btn ${tab === 'payroll' ? 'active' : ''}`} onClick={() => setTab('payroll')}>
          Payroll Runs ({runs.length})
        </button>
      </div>

      {tab === 'employees' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Add Employee</h3>
            <form onSubmit={(e) => { e.preventDefault(); createEmployee.mutate(); }} className="grid-3">
              <div>
                <label className="label">Employee Code</label>
                <input className="input" placeholder="EMP-001" value={empCode} onChange={(e) => setEmpCode(e.target.value)} required />
              </div>
              <div>
                <label className="label">Full Name</label>
                <input className="input" placeholder="Priya Nair" value={fullName} onChange={(e) => setFullName(e.target.value)} required />
              </div>
              <div>
                <label className="label">Department</label>
                <input className="input" placeholder="Engineering" value={department} onChange={(e) => setDepartment(e.target.value)} />
              </div>
              <div>
                <label className="label">Base Monthly Salary</label>
                <input className="input" type="number" step="0.01" min="0" placeholder="6000" value={salary} onChange={(e) => setSalary(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit" disabled={createEmployee.isPending}>Add Employee</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Monthly Salary</th><th>Status</th></tr></thead>
              <tbody>
                {employees.map((e) => (
                  <tr key={e.id}>
                    <td><strong>{e.employee_code}</strong></td>
                    <td>{e.full_name}</td>
                    <td>{e.department ?? '—'}</td>
                    <td>{e.currency} {Number(e.base_monthly_salary).toFixed(2)}</td>
                    <td><span className="badge badge-active">{e.status}</span></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'leaves' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createLeave.mutate(); }} className="grid-3">
              <div>
                <label className="label">Employee</label>
                <select className="select" value={leaveEmpId} onChange={(e) => setLeaveEmpId(e.target.value)} required>
                  <option value="">Select employee...</option>
                  {employees.map((e) => <option key={e.id} value={e.id}>{e.employee_code} — {e.full_name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Type</label>
                <select className="select" value={leaveType} onChange={(e) => setLeaveType(e.target.value)}>
                  <option value="annual">Annual</option>
                  <option value="sick">Sick</option>
                  <option value="unpaid">Unpaid</option>
                </select>
              </div>
              <div>
                <label className="label">Days</label>
                <input className="input" type="number" step="0.5" min="0.5" value={leaveDays} onChange={(e) => setLeaveDays(e.target.value)} required />
              </div>
              <div>
                <label className="label">Start Date</label>
                <input className="input" type="date" value={startDate} onChange={(e) => setStartDate(e.target.value)} required />
              </div>
              <div>
                <label className="label">End Date</label>
                <input className="input" type="date" value={endDate} onChange={(e) => setEndDate(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-primary" type="submit">Request Leave</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {leaves.map((l) => (
                  <tr key={l.id}>
                    <td>{l.employee?.full_name ?? '—'}</td>
                    <td style={{ textTransform: 'capitalize' }}>{l.leave_type}</td>
                    <td>{l.start_date} → {l.end_date}</td>
                    <td>{l.days}</td>
                    <td><span className={`badge ${l.status === 'approved' ? 'badge-active' : l.status === 'rejected' ? 'badge-danger' : 'badge-warn'}`}>{l.status}</span></td>
                    <td>
                      {l.status === 'pending' && (
                        <div style={{ display: 'flex', gap: 6 }}>
                          <button className="btn btn-teal" onClick={() => decideLeave.mutate({ id: l.id, status: 'approved' })}>Approve</button>
                          <button className="btn btn-danger" onClick={() => decideLeave.mutate({ id: l.id, status: 'rejected' })}>Reject</button>
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'payroll' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createPayroll.mutate(); }} className="grid-3">
              <div>
                <label className="label">Payroll Period (YYYY-MM)</label>
                <input className="input" value={periodLabel} onChange={(e) => setPeriodLabel(e.target.value)} required />
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}>
                <button className="btn btn-teal" type="submit" disabled={createPayroll.isPending}>Generate Draft Payroll</button>
              </div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Period</th><th>Employees</th><th>Gross</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {runs.map((r) => (
                  <tr key={r.id}>
                    <td><strong>{r.period_label}</strong></td>
                    <td>{r.lines_count}</td>
                    <td>{r.currency} {Number(r.total_gross).toFixed(2)}</td>
                    <td>{r.currency} {Number(r.total_deductions).toFixed(2)}</td>
                    <td><strong>{r.currency} {Number(r.total_net).toFixed(2)}</strong></td>
                    <td><span className={`badge ${r.status === 'approved' ? 'badge-active' : 'badge-warn'}`}>{r.status}</span></td>
                    <td>
                      {r.status !== 'approved' && (
                        <button className="btn btn-primary" onClick={() => approvePayroll.mutate(r.id)}>Approve Run</button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
