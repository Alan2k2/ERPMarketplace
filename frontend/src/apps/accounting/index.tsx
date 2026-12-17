import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

interface Account {
  id: number; code: string; name: string; type: string; currency: string; is_active: boolean;
}

interface JournalLine {
  id: number; account_id: number;
  account: { id: number; code: string; name: string; type: string } | null;
  description: string | null; debit: string; credit: string;
}

interface Journal {
  id: number; journal_number: string; entry_date: string; reference: string | null;
  description: string; currency: string; status: string; lines_count: number; lines: JournalLine[];
}

interface Invoice {
  id: number; invoice_type: 'receivable' | 'payable'; invoice_number: string; party_name: string;
  issue_date: string; due_date: string; subtotal: string; tax_amount: string; total_amount: string;
  currency: string; status: string;
}

interface TrialBalance {
  rows: Array<{ account_id: number; code: string; name: string; type: string; debit: string; credit: string; balance: string }>;
  total_debit: string; total_credit: string; is_balanced: boolean;
}

interface FinancialStatements {
  profit_and_loss: {
    total_revenue: string; total_expenses: string; net_income: string;
    rows: Array<{ code: string; name: string; type: string; amount: string }>;
  };
  balance_sheet: {
    total_assets: string; total_liabilities: string; total_equity: string; retained_earnings: string;
    rows: Array<{ code: string; name: string; type: string; amount: string }>;
  };
}

export default function AccountingApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'invoices' | 'journals' | 'statements' | 'trial-balance' | 'accounts'>('invoices');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  // Invoice form
  const [invType, setInvType] = useState<'receivable' | 'payable'>('receivable');
  const [partyName, setPartyName] = useState('');
  const [invSubtotal, setInvSubtotal] = useState('');
  const [invTax, setInvTax] = useState('0');
  const [invDate, setInvDate] = useState(new Date().toISOString().slice(0, 10));

  // Account form
  const [accCode, setAccCode] = useState('');
  const [accName, setAccName] = useState('');
  const [accType, setAccType] = useState('expense');

  // Journal form
  const [entryDate, setEntryDate] = useState(new Date().toISOString().slice(0, 10));
  const [description, setDescription] = useState('');
  const [debitAccountId, setDebitAccountId] = useState('');
  const [creditAccountId, setCreditAccountId] = useState('');
  const [amount, setAmount] = useState('');

  const ctx = { tenantId, companyId };

  const accountsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'accounting', 'accounts'],
    queryFn: () => apiRequest<{ data: Account[] }>('/api/v1/accounting/accounts', { context: ctx }),
  });

  const invoicesQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'accounting', 'invoices'],
    queryFn: () => apiRequest<{ data: Invoice[] }>('/api/v1/accounting/invoices', { context: ctx }),
  });

  const journalsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'accounting', 'journals'],
    queryFn: () => apiRequest<{ data: Journal[] }>('/api/v1/accounting/journals?size=25', { context: ctx }),
  });

  const tbQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'accounting', 'trial-balance'],
    queryFn: () => apiRequest<{ data: TrialBalance }>('/api/v1/accounting/reports/trial-balance', { context: ctx }),
  });

  const fsQuery = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'accounting', 'financial-statements'],
    queryFn: () => apiRequest<{ data: FinancialStatements }>('/api/v1/accounting/reports/financial-statements', { context: ctx }),
  });

  const createInvoice = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/accounting/invoices', {
        method: 'POST',
        context: ctx,
        body: {
          invoice_type: invType,
          party_name: partyName,
          issue_date: invDate,
          due_date: invDate,
          subtotal: Number(invSubtotal),
          tax_amount: Number(invTax || 0),
        },
      }),
    onSuccess: () => {
      setError(null);
      setSuccess(`${invType === 'receivable' ? 'Customer Invoice (AR)' : 'Vendor Bill (AP)'} issued and auto-posted to General Ledger.`);
      setPartyName('');
      setInvSubtotal('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const payInvoice = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/accounting/invoices/${id}/pay`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null);
      setSuccess('Payment settlement posted to Cash/Bank ledger.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const createAccount = useMutation({
    mutationFn: () => apiRequest('/api/v1/accounting/accounts', { method: 'POST', context: ctx, body: { code: accCode, name: accName, type: accType } }),
    onSuccess: () => {
      setError(null); setSuccess(`Account ${accCode} created.`); setAccCode(''); setAccName('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'accounting'] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const postJournal = useMutation({
    mutationFn: () =>
      apiRequest('/api/v1/accounting/journals', {
        method: 'POST',
        context: { ...ctx, idempotencyKey: `ui-jrn-${crypto.randomUUID()}` },
        body: {
          entry_date: entryDate,
          description,
          lines: [
            { account_id: Number(debitAccountId), debit: Number(amount), credit: 0, description: 'Debit leg' },
            { account_id: Number(creditAccountId), debit: 0, credit: Number(amount), description: 'Credit leg' },
          ],
        },
      }),
    onSuccess: () => {
      setError(null); setSuccess('Balanced immutable journal posted.'); setDescription(''); setAmount('');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const reverseJournal = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/accounting/journals/${id}/reverse`, { method: 'POST', context: ctx }),
    onSuccess: () => {
      setError(null); setSuccess('Reversing double-entry journal posted safely without modifying immutable rows.');
      qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId] });
    },
    onError: (e: Error) => { setSuccess(null); setError(e.message); },
  });

  const accounts = accountsQuery.data?.data ?? [];
  const invoices = invoicesQuery.data?.data ?? [];
  const journals = journalsQuery.data?.data ?? [];
  const tb = tbQuery.data?.data;
  const fs = fsQuery.data?.data;

  return (
    <div>
      <div className="card-header">
        <div>
          <h2 className="card-title">Financial Accounting & General Ledger</h2>
          <p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>
            Accounts Receivable (AR), Accounts Payable (AP), Immutable Double-Entry Ledger, Trial Balance, P&L & Balance Sheet.
          </p>
        </div>
        <button className="btn btn-outline" onClick={() => window.print()}>
          Print / Save PDF Report
        </button>
      </div>

      {fs && (
        <div className="kpi-grid">
          <div className="kpi-card">
            <div className="kpi-label">Total Revenue (P&L)</div>
            <div className="kpi-value">${Number(fs.profit_and_loss.total_revenue).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
          </div>
          <div className="kpi-card amber">
            <div className="kpi-label">Total Expenses (P&L)</div>
            <div className="kpi-value">${Number(fs.profit_and_loss.total_expenses).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
          </div>
          <div className="kpi-card navy">
            <div className="kpi-label">Net Income</div>
            <div className="kpi-value">${Number(fs.profit_and_loss.net_income).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
          </div>
          <div className="kpi-card indigo">
            <div className="kpi-label">Total Assets (Balance Sheet)</div>
            <div className="kpi-value">${Number(fs.balance_sheet.total_assets).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
          </div>
        </div>
      )}

      {error && <div className="alert alert-error">{error}</div>}
      {success && <div className="alert alert-success">{success}</div>}

      <div className="tabs">
        <button className={`tab-btn ${tab === 'invoices' ? 'active' : ''}`} onClick={() => setTab('invoices')}>AR Invoices & AP Bills ({invoices.length})</button>
        <button className={`tab-btn ${tab === 'journals' ? 'active' : ''}`} onClick={() => setTab('journals')}>General Ledger ({journals.length})</button>
        <button className={`tab-btn ${tab === 'statements' ? 'active' : ''}`} onClick={() => setTab('statements')}>P&L & Balance Sheet</button>
        <button className={`tab-btn ${tab === 'trial-balance' ? 'active' : ''}`} onClick={() => setTab('trial-balance')}>Trial Balance</button>
        <button className={`tab-btn ${tab === 'accounts' ? 'active' : ''}`} onClick={() => setTab('accounts')}>Chart of Accounts ({accounts.length})</button>
      </div>

      {tab === 'invoices' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Issue Customer Invoice (AR) or Vendor Bill (AP)</h3>
            <form onSubmit={(e) => { e.preventDefault(); createInvoice.mutate(); }} className="grid-3">
              <div>
                <label className="label">Document Type</label>
                <select className="select" value={invType} onChange={(e) => setInvType(e.target.value as 'receivable' | 'payable')}>
                  <option value="receivable">Customer Invoice (AR)</option>
                  <option value="payable">Vendor Bill (AP)</option>
                </select>
              </div>
              <div><label className="label">Customer / Vendor Name</label><input className="input" placeholder="Acme Enterprise Ltd" value={partyName} onChange={(e) => setPartyName(e.target.value)} required /></div>
              <div><label className="label">Issue Date</label><input className="input" type="date" value={invDate} onChange={(e) => setInvDate(e.target.value)} required /></div>
              <div><label className="label">Subtotal</label><input className="input" type="number" step="0.01" min="0.01" value={invSubtotal} onChange={(e) => setInvSubtotal(e.target.value)} required /></div>
              <div><label className="label">Tax Amount</label><input className="input" type="number" step="0.01" min="0" value={invTax} onChange={(e) => setInvTax(e.target.value)} /></div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit" style={{ width: '100%' }}>Issue & Auto-Post GL</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Number</th><th>Type</th><th>Party</th><th>Issue Date</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {invoices.length === 0 ? (
                  <tr><td colSpan={7} style={{ textAlign: 'center', color: 'var(--slate-500)' }}>No invoices or bills recorded yet.</td></tr>
                ) : (
                  invoices.map((inv) => (
                    <tr key={inv.id}>
                      <td><strong>{inv.invoice_number}</strong></td>
                      <td><span className={`badge ${inv.invoice_type === 'receivable' ? 'badge-active' : 'badge-warn'}`}>{inv.invoice_type === 'receivable' ? 'AR Invoice' : 'AP Bill'}</span></td>
                      <td>{inv.party_name}</td>
                      <td>{inv.issue_date}</td>
                      <td><strong>{inv.currency} {Number(inv.total_amount).toFixed(2)}</strong></td>
                      <td><span className={`badge ${inv.status === 'paid' ? 'badge-active' : 'badge-muted'}`}>{inv.status}</span></td>
                      <td>
                        {inv.status !== 'paid' && (
                          <button className="btn btn-primary" onClick={() => payInvoice.mutate(inv.id)}>Record Payment</button>
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'journals' && (
        <>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Post Balanced Journal Entry</h3>
            <form onSubmit={(e) => { e.preventDefault(); postJournal.mutate(); }} className="grid-3">
              <div><label className="label">Entry Date</label><input className="input" type="date" value={entryDate} onChange={(e) => setEntryDate(e.target.value)} required /></div>
              <div><label className="label">Description</label><input className="input" placeholder="e.g. Office rent payment" value={description} onChange={(e) => setDescription(e.target.value)} required /></div>
              <div><label className="label">Amount</label><input className="input" type="number" step="0.01" min="0.01" value={amount} onChange={(e) => setAmount(e.target.value)} required /></div>
              <div>
                <label className="label">Debit Account</label>
                <select className="select" value={debitAccountId} onChange={(e) => setDebitAccountId(e.target.value)} required>
                  <option value="">Select debit account...</option>
                  {accounts.map((a) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label">Credit Account</label>
                <select className="select" value={creditAccountId} onChange={(e) => setCreditAccountId(e.target.value)} required>
                  <option value="">Select credit account...</option>
                  {accounts.map((a) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
                </select>
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit" style={{ width: '100%' }}>Post Immutable Journal</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Number</th><th>Date</th><th>Description</th><th>Lines</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                {journals.map((j) => (
                  <tr key={j.id}>
                    <td><strong>{j.journal_number}</strong>{j.reference ? <div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{j.reference}</div> : null}</td>
                    <td>{j.entry_date}</td>
                    <td>{j.description}</td>
                    <td>
                      {j.lines.map((l) => (
                        <div key={l.id} style={{ fontSize: 12 }}>
                          {l.account?.code} {l.account?.name}: {Number(l.debit) > 0 ? `Dr ${Number(l.debit).toFixed(2)}` : `Cr ${Number(l.credit).toFixed(2)}`}
                        </div>
                      ))}
                    </td>
                    <td><span className="badge badge-active">{j.status}</span></td>
                    <td>
                      {!j.reference?.startsWith('REV-') && (
                        <button className="btn btn-outline" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => reverseJournal.mutate(j.id)}>
                          Reverse Entry
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === 'statements' && fs && (
        <div className="grid-2">
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Profit & Loss (Income Statement)</h3>
            <table className="table">
              <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Amount</th></tr></thead>
              <tbody>
                {fs.profit_and_loss.rows.map((r) => (
                  <tr key={r.code}><td><strong>{r.code}</strong></td><td>{r.name}</td><td style={{ textTransform: 'capitalize' }}>{r.type}</td><td>{Number(r.amount).toFixed(2)}</td></tr>
                ))}
                <tr style={{ fontWeight: 700, background: 'var(--teal-50)' }}>
                  <td colSpan={3}>Net Income</td>
                  <td>{Number(fs.profit_and_loss.net_income).toFixed(2)}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div className="card">
            <h3 className="card-title" style={{ marginBottom: 14 }}>Balance Sheet</h3>
            <table className="table">
              <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Balance</th></tr></thead>
              <tbody>
                {fs.balance_sheet.rows.map((r) => (
                  <tr key={r.code}><td><strong>{r.code}</strong></td><td>{r.name}</td><td style={{ textTransform: 'capitalize' }}>{r.type}</td><td>{Number(r.amount).toFixed(2)}</td></tr>
                ))}
                <tr style={{ fontWeight: 700, background: 'var(--slate-100)' }}>
                  <td colSpan={3}>Total Assets</td>
                  <td>{Number(fs.balance_sheet.total_assets).toFixed(2)}</td>
                </tr>
                <tr style={{ fontWeight: 700, background: 'var(--teal-50)' }}>
                  <td colSpan={3}>Total Liabilities + Equity (incl. Retained Earnings)</td>
                  <td>{(Number(fs.balance_sheet.total_liabilities) + Number(fs.balance_sheet.total_equity)).toFixed(2)}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'trial-balance' && tb && (
        <div className="card">
          <div className="card-header">
            <h3 className="card-title">Trial Balance</h3>
            <span className={`badge ${tb.is_balanced ? 'badge-active' : 'badge-danger'}`}>{tb.is_balanced ? 'Balanced' : 'Out of Balance'}</span>
          </div>
          <table className="table">
            <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
            <tbody>
              {tb.rows.map((r) => (
                <tr key={r.account_id}><td><strong>{r.code}</strong></td><td>{r.name}</td><td style={{ textTransform: 'capitalize' }}>{r.type}</td><td>{Number(r.debit).toFixed(2)}</td><td>{Number(r.credit).toFixed(2)}</td><td>{Number(r.balance).toFixed(2)}</td></tr>
              ))}
              <tr style={{ fontWeight: 700, background: 'var(--teal-50)' }}>
                <td colSpan={3}>Grand Total</td><td>{Number(tb.total_debit).toFixed(2)}</td><td>{Number(tb.total_credit).toFixed(2)}</td><td>0.00</td>
              </tr>
            </tbody>
          </table>
        </div>
      )}

      {tab === 'accounts' && (
        <>
          <div className="card">
            <form onSubmit={(e) => { e.preventDefault(); createAccount.mutate(); }} className="grid-3">
              <div><label className="label">Code</label><input className="input" placeholder="5200" value={accCode} onChange={(e) => setAccCode(e.target.value)} required /></div>
              <div><label className="label">Name</label><input className="input" placeholder="Cloud Infrastructure" value={accName} onChange={(e) => setAccName(e.target.value)} required /></div>
              <div>
                <label className="label">Type</label>
                <select className="select" value={accType} onChange={(e) => setAccType(e.target.value)}>
                  <option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="revenue">Revenue</option><option value="expense">Expense</option>
                </select>
              </div>
              <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Add Account</button></div>
            </form>
          </div>
          <div className="card">
            <table className="table">
              <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Currency</th><th>Status</th></tr></thead>
              <tbody>
                {accounts.map((a) => (
                  <tr key={a.id}><td><strong>{a.code}</strong></td><td>{a.name}</td><td style={{ textTransform: 'capitalize' }}>{a.type}</td><td>{a.currency}</td><td><span className="badge badge-active">Active</span></td></tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
