# Boltoni ERP Marketplace

**Boltoni ERP Marketplace** is a multi-tenant, modular Enterprise Resource Planning (ERP) SaaS platform built with a **Laravel 13 Modular Monolith** (**41 first-party local Composer packages**) and a **React 19 + TypeScript + Vite** lazy-loaded SPA shell.

- **41 First-Party Composer Packages**: 1 mandatory foundation (`platform-core`) + **40 independently installable, code-split ERP applications**.
- **600 Live Operational Sub-Modules (`#001`–`#600`)**: Only `platform-core` sub-modules (112) are active by default; installing an app unlocks its supporting sub-modules with **Table + 4-Stage Kanban**, **1-Click Auto-Fill Template**, **100 / Custom pagination**, and **CSV export**.
- **7-Gate Multi-Tenant Security**: Sanctum Auth, Tenant/Company Context Resolution (`X-Tenant-Id`, `X-Company-Id`), Suspension Guard, App Entitlement Gate (`app.entitled:{slug}`), RBAC (`permission:{cap}`), Super Admin Gate (`super.admin`), and Developer Gate (`dev.access`).
- **White-Label Branding & Login Page CMS**: Edit logos (URL or upload), Google Fonts, theme colors & presets, hero copy, feature showcase cards, announcement banners, and custom CSS live from the Super Admin Control Center.
- **Automated Verification**: **33 PHPUnit feature tests (593 assertions)** and zero-error TypeScript/Vite production builds.

---

## Architecture Overview

```text
React 19 + Vite SPA (Vercel)
   │  apiRequest() + X-Tenant-Id / X-Company-Id / Bearer Token
   ▼
Laravel 13 Modular Monolith (Render Docker)
   ├── 7-Gate Security & Multi-Tenant Middleware
   ├── packages/platform-core   (Org/RBAC, Marketplace, 600 Sub-Modules, Lead Connectors,
   │                             SMTP Mail, Internal Chat, Notification Controls, Tax/UOM/FX/
   │                             Fiscal/Approval Masters, Super Admin, Dev Console, Audit Center)
   ├── packages/* (40 ERP Apps) (Accounting, CRM, HRMS, Inventory, Manufacturing, Projects,
   │                             Assets, Verticals, Treasury, Recruitment, E-Commerce, Logistics,
   │                             DMS, Automation, Legal, Facility, Marketing, EHS, ITSM,
   │                             Procurement, Field Service, QMS, Knowledge, IoT, Billing,
   │                             Maintenance, PLM, Risk, Travel, Support, Construction,
   │                             Subcontract, Printing, Agency, IT Studio, Consultancy,
   │                             Healthcare, Education, Hospitality, Real Estate)
   └── Transactional Outbox / Idempotent Inbox Event Bus
```

See [BOLTONI_ERP_TECHNICAL_ARCHITECTURE_AND_GUIDE.pdf](./BOLTONI_ERP_TECHNICAL_ARCHITECTURE_AND_GUIDE.pdf) and [BOLTONI_ERP_FEATURES_SUMMARY.md](./BOLTONI_ERP_FEATURES_SUMMARY.md) for the complete architecture diagrams, workflows, and API map.

---

## Key Platform Capabilities

### Platform Core (Always Active)
- **Organization & RBAC**: Multi-company, branches, departments, custom roles, member invites, API keys.
- **Core ERP Masters**: Document Numbering Series, Multi-Currency FX Rates, Fiscal Period Locks, Multi-Tax GST/VAT/TDS Engine, Global Approval Matrix & OOO Delegation, Shared UOM Master, Holiday Calendar.
- **Lead Generation Connectors**: **Meta Lead Ads (FB/IG)**, **Justdial**, **IndiaMART**, **Google Ads**, **TradeIndia**, **LinkedIn**, **WhatsApp Business** & Custom Webhooks.
- **Communications**: Enterprise SMTP/SES/SendGrid Mailing Hub, Internal Team Chat Channels & DMs, and Granular Notification Channel Controls.
- **Immutable Security & Audit Trail**: SHA-256 Chain Seal, Forensic Trace Inspector, Security Watch Rules, and Signed SOC2/ISO Compliance Exports.

### Universal Package Toolkit v3 (Mounted on All 40 Apps)
Every installed ERP app automatically includes: **AI Executive Brief**, **Live Package Health Score (0–100%)**, **No-Code IF/THEN Automation Rules**, **Budgets & Spend Control**, **SLA Escalations**, **SOP Checklists & Runbooks**, **Team @Mention Feed**, **Tasks**, **Approvals**, **KPI/OKRs**, **Document Vault**, **Outbound Webhooks**, **Custom Fields**, **Scheduled Jobs**, **Notes**, **Audit Log**, and **CSV/JSON/PDF Export**.

### Super Admin & Developer Consoles
- **Super Admin Control Center**: Tenant provisioning, Suspend/Activate + Suspension Appeal Inbox, **White-Label Branding & Login Page CMS**, SaaS Plans & Platform MRR, Global Feature Flags / Kill-Switches, IP Security / WAF Rules, Audited Support Access, and Global Broadcasts.
- **Developer DevOps Console**: Live API Route Explorer & Tester, Automated DevOps Diagnostics Scanner, Outbox Event Replayer, Frontend Crash Telemetry, Database Schema & Read-Only SQL Explorer + Saved SQL Snippets, Migration Runner, and Cache Orchestrator.

---

## Local Development Setup

### Prerequisites
- PHP `8.3+` (with `pdo_sqlite`, `bcmath`, `mbstring`, `zip`) & Composer `2.x`
- Node.js `20+` & npm

### 1. Backend (Laravel 13)
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --force
php artisan serve
```
Backend API runs at `http://127.0.0.1:8000`.

### 2. Frontend (React 19 + Vite)
```bash
cd frontend
npm install
npm run dev
```
Frontend SPA runs at `http://localhost:5173`.

### 3. Run Automated Tests & Production Build
```bash
# Backend PHPUnit suite (33 tests, 593 assertions)
cd backend && php artisan test

# Frontend TypeScript & Vite build (40 lazy-loaded app bundles)
cd frontend && npm run build
```

---

## Live Cloud Deployment (Render + Vercel)

### 1. Deploy Backend on Render (Docker Blueprint)
This repository includes a root [`Dockerfile`](./Dockerfile) and [`render.yaml`](./render.yaml) that package both `packages/*` and `backend/` together.
1. Go to [Render Dashboard](https://dashboard.render.com/) → **New + → Blueprint** (or **Web Service**).
2. Connect GitHub repository: `https://github.com/Alan2k2/ERPMarketplace`.
3. Render automatically detects `render.yaml` (`boltoni-erp-api`, Docker runtime, health check `/up`).
4. Set environment variable:
   - `FRONTEND_URL` = your live Vercel URL (e.g. `https://erp-marketplace.vercel.app`)
   - *(Optional for persistent production DB)*: Attach a Render PostgreSQL/MySQL database and set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
5. Deploy and copy your live Render URL (e.g. `https://boltoni-erp-api.onrender.com`).

### 2. Deploy Frontend on Vercel
This repository includes [`frontend/vercel.json`](./frontend/vercel.json) with SPA fallback rewrites.
1. Go to [Vercel Dashboard](https://vercel.com/new) → Import `Alan2k2/ERPMarketplace`.
2. Set **Root Directory** to `frontend`.
3. Framework Preset: **Vite** (`Build Command: npm run build`, `Output Directory: dist`).
4. Add Environment Variable:
   - `VITE_API_BASE_URL` = your live Render backend URL (e.g. `https://boltoni-erp-api.onrender.com`, no trailing slash).
5. Click **Deploy** — your live Vercel frontend will immediately connect to your Render backend!

---

## License
Proprietary — Boltoni ERP Marketplace.
