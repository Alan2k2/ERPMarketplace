import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function TreasuryApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'banks' | 'expenses' | 'budgets'>('banks');
  const [bankName, setBankName] = useState(''); const [accLabel, setAccLabel] = useState(''); const [balance, setBalance] = useState('');
  const [empName, setEmpName] = useState(''); const [expCat, setExpCat] = useState('Travel'); const [expAmt, setExpAmt] = useState('');
  const [dept, setDept] = useState(''); const [period, setPeriod] = useState('2026-Q4'); const [alloc, setAlloc] = useState('');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'treasury'],
    queryFn: () => apiRequest<{
      bank_accounts: Array<{ id: number; bank_name: string; account_label: string; balance: string; currency: string }>;
      expense_claims: Array<{ id: number; claim_number: string; employee_name: string; category: string; amount: string; status: string }>;
      budgets: Array<{ id: number; department: string; fiscal_period: string; allocated_amount: string; spent_amount: string }>;
    }>('/api/v1/treasury/overview', { context: ctx }),
  });

  const addBank = useMutation({
    mutationFn: () => apiRequest('/api/v1/treasury/banks', { method: 'POST', context: ctx, body: { bank_name: bankName, account_label: accLabel, balance: Number(balance) } }),
    onSuccess: () => { setBankName(''); setAccLabel(''); setBalance(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'treasury'] }); },
  });

  const addExp = useMutation({
    mutationFn: () => apiRequest('/api/v1/treasury/expenses', { method: 'POST', context: ctx, body: { employee_name: empName, category: expCat, amount: Number(expAmt) } }),
    onSuccess: () => { setEmpName(''); setExpAmt(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'treasury'] }); },
  });

  const approveExp = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/treasury/expenses/${id}/approve`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'treasury'] }),
  });

  const addBudget = useMutation({
    mutationFn: () => apiRequest('/api/v1/treasury/budgets', { method: 'POST', context: ctx, body: { department: dept, fiscal_period: period, allocated_amount: Number(alloc) } }),
    onSuccess: () => { setDept(''); setAlloc(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'treasury'] }); },
  });

  const banks = q.data?.bank_accounts ?? [];
  const expenses = q.data?.expense_claims ?? [];
  const budgets = q.data?.budgets ?? [];
  const totalCash = banks.reduce((s, b) => s + Number(b.balance), 0);

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">Banking, Treasury & Budgets</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Corporate bank accounts, cashflow, expense reimbursements, and departmental budgets.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Total Cash Balance</div><div className="kpi-value">${totalCash.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Bank Accounts</div><div className="kpi-value">{banks.length}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Expense Claims</div><div className="kpi-value">{expenses.length}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Active Budgets</div><div className="kpi-value">{budgets.length}</div></div>
      </div>
      <div className="tabs">
        <button className={`tab-btn ${tab === 'banks' ? 'active' : ''}`} onClick={() => setTab('banks')}>Bank Accounts ({banks.length})</button>
        <button className={`tab-btn ${tab === 'expenses' ? 'active' : ''}`} onClick={() => setTab('expenses')}>Expense Claims ({expenses.length})</button>
        <button className={`tab-btn ${tab === 'budgets' ? 'active' : ''}`} onClick={() => setTab('budgets')}>Budgets ({budgets.length})</button>
      </div>
      {tab === 'banks' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addBank.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Bank Name</label><input className="input" placeholder="JP Morgan Chase" value={bankName} onChange={(e) => setBankName(e.target.value)} required /></div>
            <div><label className="label">Account Label</label><input className="input" placeholder="Operating Checking ••4821" value={accLabel} onChange={(e) => setAccLabel(e.target.value)} required /></div>
            <div><label className="label">Opening Balance</label><input className="input" type="number" step="0.01" value={balance} onChange={(e) => setBalance(e.target.value)} required /></div>
            <div><button className="btn btn-teal" type="submit">Add Bank Account</button></div>
          </form>
          <table className="table"><thead><tr><th>Bank</th><th>Account</th><th>Balance</th></tr></thead><tbody>
            {banks.map((b) => <tr key={b.id}><td><strong>{b.bank_name}</strong></td><td>{b.account_label}</td><td><strong>{b.currency} {Number(b.balance).toLocaleString(undefined, { minimumFractionDigits: 2 })}</strong></td></tr>)}
          </tbody></table>
        </div>
      )}
      {tab === 'expenses' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addExp.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Employee</label><input className="input" value={empName} onChange={(e) => setEmpName(e.target.value)} required /></div>
            <div><label className="label">Category</label><input className="input" value={expCat} onChange={(e) => setExpCat(e.target.value)} required /></div>
            <div><label className="label">Amount</label><input className="input" type="number" step="0.01" value={expAmt} onChange={(e) => setExpAmt(e.target.value)} required /></div>
            <div><button className="btn btn-primary" type="submit">Submit Claim</button></div>
          </form>
          <table className="table"><thead><tr><th>Claim #</th><th>Employee</th><th>Category</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {expenses.map((e) => <tr key={e.id}><td><strong>{e.claim_number}</strong></td><td>{e.employee_name}</td><td>{e.category}</td><td>${Number(e.amount).toFixed(2)}</td><td><span className={`badge ${e.status === 'reimbursed' ? 'badge-active' : 'badge-warn'}`}>{e.status}</span></td><td>{e.status !== 'reimbursed' && <button className="btn btn-teal" onClick={() => approveExp.mutate(e.id)}>Reimburse</button>}</td></tr>)}
          </tbody></table>
        </div>
      )}
      {tab === 'budgets' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addBudget.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Department</label><input className="input" placeholder="Engineering" value={dept} onChange={(e) => setDept(e.target.value)} required /></div>
            <div><label className="label">Fiscal Period</label><input className="input" value={period} onChange={(e) => setPeriod(e.target.value)} required /></div>
            <div><label className="label">Allocated Amount</label><input className="input" type="number" step="0.01" value={alloc} onChange={(e) => setAlloc(e.target.value)} required /></div>
            <div><button className="btn btn-teal" type="submit">Set Budget</button></div>
          </form>
          <table className="table"><thead><tr><th>Department</th><th>Period</th><th>Allocated</th><th>Spent</th></tr></thead><tbody>
            {budgets.map((b) => <tr key={b.id}><td><strong>{b.department}</strong></td><td>{b.fiscal_period}</td><td>${Number(b.allocated_amount).toLocaleString()}</td><td>${Number(b.spent_amount).toLocaleString()}</td></tr>)}
          </tbody></table>
        </div>
      )}
    </div>
  );
}
