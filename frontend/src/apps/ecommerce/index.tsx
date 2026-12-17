import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '../../lib/api';
import type { ProductAppProps } from '../../appRegistry';

export default function EcommerceApp({ tenantId, companyId }: ProductAppProps) {
  const qc = useQueryClient();
  const ctx = { tenantId, companyId };
  const [tab, setTab] = useState<'orders' | 'subscriptions' | 'coupons'>('orders');
  const [cust, setCust] = useState(''); const [amt, setAmt] = useState('');
  const [subCust, setSubCust] = useState(''); const [plan, setPlan] = useState('Enterprise Pro'); const [price, setPrice] = useState('299');
  const [cpnCode, setCpnCode] = useState(''); const [disc, setDisc] = useState('15');

  const q = useQuery({
    queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'],
    queryFn: () => apiRequest<{
      orders: Array<{ id: number; order_number: string; customer_name: string; channel: string; total_amount: string; status: string }>;
      subscriptions: Array<{ id: number; customer_name: string; plan_name: string; monthly_price: string; status: string }>;
      coupons: Array<{ id: number; code: string; discount_percent: string; redemptions: number }>;
    }>('/api/v1/ecommerce/overview', { context: ctx }),
  });

  const addOrder = useMutation({
    mutationFn: () => apiRequest('/api/v1/ecommerce/orders', { method: 'POST', context: ctx, body: { customer_name: cust, total_amount: Number(amt) } }),
    onSuccess: () => { setCust(''); setAmt(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'] }); },
  });

  const shipOrder = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`/api/v1/ecommerce/orders/${id}/status`, { method: 'POST', context: ctx, body: { status } }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'] }),
  });

  const addSub = useMutation({
    mutationFn: () => apiRequest('/api/v1/ecommerce/subscriptions', { method: 'POST', context: ctx, body: { customer_name: subCust, plan_name: plan, monthly_price: Number(price) } }),
    onSuccess: () => { setSubCust(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'] }); },
  });

  const addCoupon = useMutation({
    mutationFn: () => apiRequest('/api/v1/ecommerce/coupons', { method: 'POST', context: ctx, body: { code: cpnCode, discount_percent: Number(disc) } }),
    onSuccess: () => { setCpnCode(''); qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'] }); },
  });

  const redeemCoupon = useMutation({
    mutationFn: (id: number) => apiRequest(`/api/v1/ecommerce/coupons/${id}/redeem`, { method: 'POST', context: ctx }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tenant', tenantId, 'company', companyId, 'ecommerce'] }),
  });

  const orders = q.data?.orders ?? [];
  const subs = q.data?.subscriptions ?? [];
  const coupons = q.data?.coupons ?? [];
  const mrr = subs.reduce((s, x) => s + Number(x.monthly_price), 0);

  return (
    <div>
      <div className="card-header"><div><h2 className="card-title">E-Commerce, Subscriptions & Loyalty</h2><p style={{ margin: '4px 0 0', fontSize: 13, color: 'var(--slate-500)' }}>Online orders, recurring MRR subscriptions, and promotional coupon engine.</p></div></div>
      <div className="kpi-grid">
        <div className="kpi-card"><div className="kpi-label">Monthly Recurring Revenue (MRR)</div><div className="kpi-value">${mrr.toLocaleString(undefined, { minimumFractionDigits: 2 })}</div></div>
        <div className="kpi-card navy"><div className="kpi-label">Online Orders</div><div className="kpi-value">{orders.length}</div></div>
        <div className="kpi-card indigo"><div className="kpi-label">Active Subscribers</div><div className="kpi-value">{subs.length}</div></div>
        <div className="kpi-card amber"><div className="kpi-label">Promo Coupons</div><div className="kpi-value">{coupons.length}</div></div>
      </div>
      <div className="tabs">
        <button className={`tab-btn ${tab === 'orders' ? 'active' : ''}`} onClick={() => setTab('orders')}>Web Orders ({orders.length})</button>
        <button className={`tab-btn ${tab === 'subscriptions' ? 'active' : ''}`} onClick={() => setTab('subscriptions')}>Subscriptions ({subs.length})</button>
        <button className={`tab-btn ${tab === 'coupons' ? 'active' : ''}`} onClick={() => setTab('coupons')}>Coupons ({coupons.length})</button>
      </div>
      {tab === 'orders' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addOrder.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Customer</label><input className="input" value={cust} onChange={(e) => setCust(e.target.value)} required /></div>
            <div><label className="label">Order Total</label><input className="input" type="number" step="0.01" value={amt} onChange={(e) => setAmt(e.target.value)} required /></div>
            <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-teal" type="submit">Create Web Order</button></div>
          </form>
          <table className="table"><thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>
            {orders.map((o) => <tr key={o.id}><td><strong>{o.order_number}</strong></td><td>{o.customer_name}</td><td>${Number(o.total_amount).toFixed(2)}</td><td><span className={`badge ${o.status === 'delivered' ? 'badge-active' : 'badge-warn'}`}>{o.status}</span></td><td>{o.status !== 'delivered' && <button className="btn btn-primary" onClick={() => shipOrder.mutate({ id: o.id, status: o.status === 'paid' ? 'shipped' : 'delivered' })}>Mark {o.status === 'paid' ? 'Shipped' : 'Delivered'}</button>}</td></tr>)}
          </tbody></table>
        </div>
      )}
      {tab === 'subscriptions' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addSub.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Customer</label><input className="input" value={subCust} onChange={(e) => setSubCust(e.target.value)} required /></div>
            <div><label className="label">Plan</label><input className="input" value={plan} onChange={(e) => setPlan(e.target.value)} required /></div>
            <div><label className="label">Monthly Price</label><input className="input" type="number" value={price} onChange={(e) => setPrice(e.target.value)} required /></div>
            <div><button className="btn btn-teal" type="submit">Activate Subscription</button></div>
          </form>
          <table className="table"><thead><tr><th>Customer</th><th>Plan</th><th>MRR</th><th>Status</th></tr></thead><tbody>
            {subs.map((s) => <tr key={s.id}><td><strong>{s.customer_name}</strong></td><td>{s.plan_name}</td><td>${Number(s.monthly_price).toFixed(2)}/mo</td><td><span className="badge badge-active">{s.status}</span></td></tr>)}
          </tbody></table>
        </div>
      )}
      {tab === 'coupons' && (
        <div className="card">
          <form onSubmit={(e) => { e.preventDefault(); addCoupon.mutate(); }} className="grid-3" style={{ marginBottom: 16 }}>
            <div><label className="label">Coupon Code</label><input className="input" placeholder="SAVE20" value={cpnCode} onChange={(e) => setCpnCode(e.target.value)} required /></div>
            <div><label className="label">Discount %</label><input className="input" type="number" value={disc} onChange={(e) => setDisc(e.target.value)} required /></div>
            <div style={{ display: 'flex', alignItems: 'flex-end' }}><button className="btn btn-primary" type="submit">Create Coupon</button></div>
          </form>
          <table className="table"><thead><tr><th>Code</th><th>Discount</th><th>Redemptions</th><th>Action</th></tr></thead><tbody>
            {coupons.map((c) => <tr key={c.id}><td><code>{c.code}</code></td><td>{c.discount_percent}% OFF</td><td>{c.redemptions}</td><td><button className="btn btn-teal" style={{ padding: '4px 9px', fontSize: 11.5 }} onClick={() => redeemCoupon.mutate(c.id)}>Redeem</button></td></tr>)}
          </tbody></table>
        </div>
      )}
    </div>
  );
}
