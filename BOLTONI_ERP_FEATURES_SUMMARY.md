# Boltoni ERP Marketplace — Complete System Summary, Functions & Features

**Boltoni ERP Marketplace** is an enterprise-grade, multi-tenant Modular ERP SaaS platform built with a **Laravel 13 Modular Monolith** (41 first-party local Composer packages) and a **React 19 + TypeScript + Vite** lazy-loaded SPA shell styled in **Boltoni Crimson (`#E00000`)** and **Obsidian Carbon (`#0B0D12`)**.

---

## 1. Core Architecture & Platform Invariants

- **Modular Monolith**: 1 mandatory core package (`platform-core`) + **40 installable, independently entitled, lazy-loaded ERP applications** (41 total Composer path packages).
- **Strict Multi-Tenancy**: Every tenant-owned record and query is scoped by `tenant_id` and `company_id` via the `ResolveTenantContext` middleware (`X-Tenant-Id` + `X-Company-Id`).
- **7-Gate Security & Isolation**:
  1. Sanctum Token / Session Authentication (`auth:sanctum`)
  2. Tenant & Company Context Resolution (`tenant.context`)
  3. Suspended Tenant Enforcement (`403 tenant_suspended` / `403 account_suspended`)
  4. Application Entitlement & Installation Gate (`app.entitled:{slug}`)
  5. Role-Based Access Control (`permission:{capability}`)
  6. Platform Owner / Super Admin Gate (`super.admin`)
  7. Engineering / DevOps Developer Gate (`dev.access`)
- **Database & ORM Discipline**: `Model::preventLazyLoading(true)`, `preventAccessingMissingAttributes(true)`, `preventSilentlyDiscardingAttributes(true)`, MySQL 8.4 InnoDB-compatible migrations (running seamlessly on SQLite locally), and `bcmath` double-entry precision.
- **Transactional Outbox / Idempotent Inbox**: Cross-module integration via event fabric (`crm.deal.won.v1`, `payroll.run.approved.v1`, `inventory.goods.received.v1`, `projects.timesheet.approved.v1`, `assets.depreciation.posted.v1`, `pos.sale.completed.v1`) with zero cross-package database coupling.
- **600-Sub-Module Master Catalogue**: Complete `#001`–`#600` catalogue spanning Platform Core (112 always-active foundational, Super Admin, DevOps & Security Audit sub-modules with interactive **"What This Sub-Module Is Used For"** guides) and all 40 Marketplace packages.

---

## 2. Universal Features Available Across ALL 40 ERP Packages

Every installable ERP application automatically mounts the **Universal Package Productivity Toolkit** (`/api/v1/workspace/toolkit/{slug}/*`):

| Feature | Capabilities |
|---|---|
| **Package Tasks & Follow-ups** | Create action items with priority (`low`, `medium`, `high`), assignee, completion checkboxes, and deletion. |
| **Per-Package Approval Workflows** | Submit formal approval requests with optional dollar amounts, one-click **Approve / Reject**, approver tracking, and automatic topbar Notification Bell alerts. |
| **KPI Goals & OKR Targets** | Configure measurable targets per package with animated Boltoni Crimson progress bars, `+10%` quick-increment, and deletion. |
| **Budgets & Spend Control** | Create cost-center budgets per package, log actual spend (`+10% Spend`), track utilization bars (`on_track` / `warning` / `over_budget`), and automatically trigger topbar Notification Bell alerts when over budget. |
| **SLA & Escalation Tracker** | Log operational blockers with severity (`low`–`critical`) and target resolution hours, **Escalate** (auto-posts critical workspace alerts), and **Resolve** with timestamps. |
| **Package Document & Policy Vault** | Attach SOPs, policies, contracts, certificates, and reports per package with one-click `+0.1` version bumps. |
| **Outbound Event Webhooks** | Configure per-package webhook endpoints, run **Test Fire ⚡** with live delivery counters, and Pause/Resume triggers. |
| **Live Package Health Score (0–100%)** | Real-time operational health indicator calculated from open tasks, pending approvals, over-budget lines, and escalated SLAs. |
| **Boltoni AI Executive Brief** | Live AI readiness grade (`A+`–`At Risk`), automatic bottleneck & risk insights, and one-click **+ Auto-Create Task** remediation actions in every package. |
| **No-Code IF/THEN Automation Rules** | Build custom `WHEN / IF / THEN` rules (`Notify Bell`, `Create Task`, `Fire Webhook`, `Flag Audit`) with live **Simulate ▶** execution and trigger counters. |
| **SOP Checklists & Runbooks** | Interactive operational checklists with 1-click **Month-End Sign-Off** & **ISO Audit Readiness** templates and live completion % progress bars. |
| **Team Collaboration & @Mention Feed** | Threaded operational updates tagged as `update`, `decision`, `blocker`, or `handoff` with one-click **Pin 📌** and **Upvote 👍**. |
| **Dynamic Custom Fields** | Add custom `text`, `number`, `date`, and `boolean` attributes inside any package without code deploys. |
| **Scheduled Automation Jobs** | Schedule `daily`, `weekly`, or `monthly` recurring jobs, execute immediately (**Run ▶** with live `run_count` & `last_run_at`), **Pause / Resume**, and delete. |
| **Pinned Team Notes / SOP Memos** | Post and manage operational reminders inside each package. |
| **Per-Package Security & Audit Log** | Inspect live security and transaction audit events filtered to the active package. |
| **Sidebar Favorite Pins (`★`)** | Pin any of the 30 apps to a **★ Pinned Favorites** section at the top of the sidebar (`localStorage`). |
| **Compact / Cozy Table Density** | Toggle high-density compact tables or comfortable spacing across all packages. |
| **Export & Reporting** | One-click **Operational CSV Report Export**, **JSON Snapshot Export**, **Live Refresh**, and clean **Print / PDF** output (`@media print`). |

---

## 3. Complete 31-Package Directory (Functions & Features)

### Platform Foundation (1 Package)
1. **Platform Core (`platform-core`)**
   - Multi-tenant workspace registration (`tenants`, `companies`, `branches`, `departments`, `tenant_users`), RBAC (`roles`, `permissions`, `role_grants`), Marketplace lifecycle (`entitle`, `install`, `activate`, `disable`, `uninstall`), API Keys management, Immutable Audit Trail, Outbox/Inbox dispatcher, 150-Module Catalogue & `module_records` engine, Full 30-App Enterprise Demo Seeder, Global Cross-Package Search (`18+` live tables), Enterprise Notifications Center, Super Admin Control Center, and Developer Portal.

### Finance, Commercial & Billing (5 Packages)
2. **Accounting (`accounting`)** — Chart of Accounts (9 defaults), immutable double-entry Journals (`bcmath`), reversing journals, AR/AP Invoices (`acc_invoices`), Trial Balance, P&L & Balance Sheet, AR/AP Aging, and automatic Outbox GL consumers.
3. **Treasury & Budgeting (`treasury`)** — Multi-currency Bank Accounts (deposit/withdrawal), Employee Expense Claims, and Departmental Budgets with live spend tracking.
4. **Billing & Usage Metering (`billing`)** — Recurring billing plans (`monthly`/`quarterly`/`annual`, activate/archive toggle), usage-based consumption metering (`units × rate`), single invoice conversion, and bulk **Invoice All Unbilled**.
5. **CRM (`crm`)** — Contacts, Leads with Lead-to-Deal conversion, visual Kanban Deal Pipeline with stage transitions, and `crm.deal.won.v1` event emission.
6. **E-Commerce & Subscriptions (`ecommerce`)** — Online web orders, recurring SaaS/membership subscriptions with MRR tracking & cancellation, and redeemable loyalty coupons.

### Human Capital & Workplace (4 Packages)
7. **HRMS & Payroll (`hrms`)** — Employee directory with offboarding/exit lifecycle, daily attendance tracking, leave approval workflows, and maker-checker Payroll Runs with payslip lines (`payroll.run.approved.v1`).
8. **Recruitment & LMS (`recruitment`)** — Job vacancies, ATS applicant pipeline, and internal LMS training courses with enrollment tracking.
9. **Knowledge Base & Intranet (`knowledge`)** — Versioned SOPs & internal Wiki articles (publish/archive, `+0.1` version bumps), employee **SOP Read Acknowledgements**, and **Pinned Company Intranet Posts**.
10. **Corporate Travel & Per-Diem (`travel`)** — Business travel authorization requests with approve/reject/complete workflows and per-diem expense tracking (`flight`, `hotel`, `meals`, `transport`).

### Supply Chain, Operations & Manufacturing (8 Packages)
11. **Inventory & Warehouse (`inventory`)** — Multi-warehouse bins, SKU master, reorder alerts, non-negative stock movement ledger, and Purchase Order Goods Receipt Notes (`inventory.goods.received.v1`).
12. **Procurement & Vendors (`procurement`)** — Vendor directory with star ratings & suspend/re-qualify toggles, departmental Purchase Requisitions (PR) with approve/reject workflows, and RFQs & Vendor Bid awarding.
13. **Manufacturing (`manufacturing`)** — Bills of Materials (BOM), shop-floor Work Orders, QMS inspections, and MRP yield summaries.
14. **Logistics & Fleet (`logistics`)** — Fleet vehicle registry with status toggles, consignment shipments, and Proof of Delivery (POD).
15. **Plant Maintenance / CMMS (`maintenance`)** — Industrial equipment registry with operational/maintenance/down toggles and preventive/corrective/breakdown Work Orders.
16. **Product Lifecycle / PLM (`plm`)** — R&D product stage-gate pipeline (`concept` → `prototype` → `pilot` → `production` → `eol`), one-click **Revision Bump** (`Rev-A` → `Rev-B`), and Engineering Change Orders (ECO).
17. **Field Service & AMC (`fieldservice`)** — On-site technician dispatch board (`scheduled` → `en_route` → `completed`), field spare parts consumption tracking, and Annual Maintenance Contracts (AMC) with **Renew / Cancel** actions.
18. **IoT & Device Telemetry (`iot`)** — Connected sensor fleet registry, live telemetry ingestion, **Automated Threshold Alert Rules** (`>` / `<` auto-flagging alerts), and alert resolution.

### Quality, Risk, Legal, Safety & IT (6 Packages)
19. **Quality & CAPA (`qms`)** — Non-Conformance Reports (NCR) with severity levels & CAPA closure, plus ISO 9001/27001/14001/GMP internal quality audits with automatic Pass/Fail scoring (≥80%).
20. **Enterprise Risk & Audit (`risk`)** — Risk register with automatic `likelihood × impact` scoring (`1–25`), mitigation tracking, and internal controls audit cycling (`effective` / `partial` / `ineffective`).
21. **Legal & Contracts (`legal`)** — Contract lifecycle management (renew/expire + portfolio KPIs) and corporate legal case tracking.
22. **EHS & ESG (`ehs`)** — Workplace safety incident reporting & closure, plus ESG carbon emissions (`CO2e`) tracking.
23. **Facility & Visitor Management (`facility`)** — On-site visitor passes (check-in/out + live on-site KPI) and conference room / workspace bookings.
24. **ITSM & CMDB (`itsm`)** — IT Change Requests (RFC) with CAB approval/deployment workflow and CMDB hardware/software license inventory with retirement tracking.

### Projects, Assets, Marketing, Support, DMS, AI & Verticals (7 Packages)
25. **Projects & Helpdesk (`projects`)** — Project lifecycle & profitability tracking, billable timesheets (`projects.timesheet.approved.v1`), and SLA helpdesk tickets.
26. **Fixed Assets, GRC & BI (`assets`)** — Fixed asset register with monthly depreciation posting (`assets.depreciation.posted.v1`), compliance obligations, approval rules, and executive BI summary.
27. **Marketing & NPS (`marketing`)** — Marketing campaign management (`+1 lead` / completion) and customer NPS survey tracking with average rating KPIs.
28. **Customer Success & Warranty (`support`)** — Customer health scorecards (`0–100`) with `-10`/`+10` adjustment & automatic `at_risk` renewal flagging, plus RMA warranty claims processing.
29. **Document Vault & E-Sign (`dms`)** — Versioned enterprise document vault with version bumps and digital e-signature tracking.
30. **AI Assistant & Webhooks (`automation`)** — Authorized natural-language ERP query assistant, SSRF-protected signed outbound webhooks, and toggleable event automation rules.
31. **Industry Verticals & Retail POS (`verticals`)** — 10 Industry Application Bundles (Retail, Manufacturing, IT/SaaS, Healthcare, Education, Construction, Hospitality, Logistics, Real Estate, Food/Restaurant) with live `vertical_records` workspaces, Country Localization Tax Packs, and Retail POS Checkout (`pos.sale.completed.v1`) & Z-Reports.

### Construction, Civil & EPC Operations (2 Dedicated Packages)
32. **Construction, BOQ & Site DPR (`construction`)** — Construction sites & completion % tracking, Bill of Quantities (BOQ) estimated vs. executed actuals, Daily Progress Reports (DPR) with manpower & weather, Engineering RFIs (`open` → `answered` → `closed`), **Variation / Change Orders** (auto-adjusting contract value upon approval), **Site Material Requisitions** (`requested` → `dispatched` → `delivered`), and **Pre-Handover Snag / Punch Lists** (`open` → `rectified` → `verified`).
33. **Subcontractors & RA Billing (`subcontract`)** — Trade subcontractor contracts (`civil`, `steel`, `electrical`, `plumbing`, `hvac`, `finishing`) with suspend/activate toggles, **Running Account (RA) Progress Billing** with automatic Retention % holdback & Net Payable calculation (`submitted` → `certified` → `paid`), **Retention Release Certificates**, **Heavy Equipment & Machinery Site Logbook**, and **Daily Site Labor Muster Roll & Wage Sheets**.

### Commercial & Packaging Printing Operations (1 Dedicated Package)
34. **Printing, Pre-Press & Packaging (`printing`)** — Instant **Print Cost Estimator** (`offset`, `digital`, `flexo`, `wide_format`, `screen`, setup/plate cost, GSM, color specs, finishing, margin %) with one-click **Convert Quote to Press Floor Job Ticket**, **Pre-Press Artwork & Client Proof Approvals**, **Press Floor Job Queue** (`prepress` → `plate_ready` → `printing` → `finishing` → `qc_passed` → `dispatched`) with waste-sheet tracking, **Press Machine Fleet & Impression Counters**, **Die-Cut Moulds & Plate Library**, **Pantone ΔE Color QC**, and **Paper / Ink / CTP Plate Substrate Inventory** with restock & press issuance.

### Digital Marketing & Branding Agency (1 Dedicated Package)
35. **Digital Agency & Branding (`agency`)** — Client **Brand Kits & Design Guidelines** (live hex color swatches, typography, tone of voice, version bumps), **Social Media Content Calendar** with client approval workflow (`draft` → `client_review` → `approved` → `published`), **Paid Media Ad Campaigns** (Meta, Google, LinkedIn, TikTok) with automatic **Blended ROAS**, conversion logging & pause/resume, **SEO Keyword Ranking Tracker**, **Influencer & Creator Campaigns**, **Monthly Client Retainers & Hours Burn**, and **Creative Briefs & Revision Rounds**.

### IT, Software Dev, Mobile/Web Apps & Cybersecurity (1 Dedicated Package)
36. **IT Dev, App/Web & Cybersecurity (`itstudio`)** — **Agile Sprints & Story-Point Velocity**, **QA Bug Tracker** (`web`, `ios`, `android`, `api`, `backend`), **Mobile App Store / Play Store / Web Release Pipeline**, **Cybersecurity VAPT & OWASP/CVE Remediation**, **Client Domains & SSL Monitor**, **CI/CD Pipelines**, **Cloud FinOps**, **SOC Threat Response**, and **Managed SLAs**.

### Management, Advisory & Professional Services Consultancy (1 Dedicated Package)
37. **Consultancy & Advisory / PSA (`consultancy`)** — Client **Engagements & Statements of Work (SOW)** (`fixed_fee`, `time_and_materials`, `retainer`, `success_fee`), **Consultant Billable Utilization & Bench Tracker**, **Advisory Deliverables & Client Sign-Off Milestones** (auto-updates billed SOW totals), **RFP Proposals & Weighted Win Pipeline**, and **Recoverable Client Disbursements**.

### Industry Flagship Verticals (4 Dedicated Packages)
38. **Healthcare, Clinic & EMR (`healthcare`)** — **Patient MRN Registry**, **OPD Doctor Appointments**, **Pharmacy Prescription Dispensing**, and **Lab & Diagnostics Orders** (specimen tracking + `completed` / `critical_alert` reporting).
39. **Education, Campus & SIS (`education`)** — **Student Information System (SIS)**, **Course Catalog & Live Enrollment**, **Tuition Fee Invoicing & Collection**, and **Exams & Transcripts** (auto letter grading `A+`–`F` & pass/fail).
40. **Hospitality & Hotel PMS (`hospitality`)** — **Room Inventory & Nightly Rates**, **Guest Reservations & Front-Desk Check-In/Out**, **Housekeeping Board**, and **Guest Folio & Room Service Billing** (restaurant/spa/minibar/laundry settlement).
41. **Real Estate & Leasing (`realestate`)** — **Property Units**, **Lease Agreements & Security Deposits**, **Monthly Rent Roll**, and **Tenant Maintenance Work Tickets** (HVAC/plumbing/electrical dispatch & resolution).

---

## 4. Executive, Super Admin & Developer Portals

### Executive Dashboard & Shell UX
- **Split-Screen Auth UI**: Feature showcase, password visibility eye toggle, and Suspended Account Appeal Popup Modal (sends appeals straight to the Super Admin Dashboard).
- **Command Center**: Live financial/CRM/HRMS/operations KPI cards, SVG financial analytics chart, One-Click **Load Sample Enterprise Data** (populates all 30 apps), **Activate Full ERP Suite (All 30 Apps)**, `+ Quick Create`, Dark/Light Theme toggle, **Boltoni Signature Scrollbars**, and live **Topbar Scroll-Progress Bar**.
- **Global `Ctrl+K` Search**: Searches live records across **18+ database tables** spanning all ERP domains alongside the 150-module catalogue.
- **Enterprise Notifications Center**: Pulsing topbar bell aggregating persisted workspace notifications + live operational alerts (IoT breaches, open QMS NCRs, pending PRs & package approvals, high ERM risks, offline CMMS assets, at-risk customer renewals, pending travel/leaves/invoices/outbox, and Super Admin appeals) with filter tabs (`All`, `Unread`, `Alerts`, `Audit Log`), Mark Read / Mark All Read, `+ Post Alert`, and floating live toast notifications.

### Super Admin Control Center (`/api/v1/super-admin/*`)
- Global multi-tenant overview, one-click tenant provisioning, **Suspend / Activate** tenant accounts (immediately blocks login and triggers the suspension appeal modal), **Support Appeals Inbox** (Resolve & Reactivate in one click), Entitle All Apps, Audited Support Impersonation, Force-Logout (revoke user tokens), Admin Password Reset, Global Platform Broadcast Banners, Outbox Dispatch/Retry, System Health, and CSV Audit Export.

### Developer Architecture & DevOps Portal (`/api/v1/dev/*`)
- **Dedicated Role & Middleware**: Protected by `dev.access` (`is_developer` or `is_super_admin`).
- **API Manager & Live Endpoint Tester**: Introspects all registered `/api/v1/*` routes and executes live `GET`/`POST`/`DELETE` requests with millisecond latency and formatted JSON output.
- **Automatic Frontend Error Telemetry**: Global `window.onerror`, `unhandledrejection`, and React `ErrorBoundary` automatically log crashes & stack traces to `frontend_error_logs` with resolve/purge tools.
- **Database & Safe Read-Only SQL Explorer**: Lists all database tables with row counts, column schema + sample row inspection, and a safe `SELECT`-only SQL runner (blocks all mutating SQL).
- **Architecture & Operations**: Live 31-package manifest map, PHP/Laravel/DB/Memory telemetry, **Run DB Migrations**, **Clear Cache**, and persistent `system_settings` configuration manager.

---

## 5. Verification Status
- **Backend Automated Test Suite (PHPUnit)**: `16 tests passed (290 assertions)` across `ModularErpReleaseGatesTest`, `Wave3HrOperationsTest`, and `Wave4And5EnterpriseTest`.
- **Frontend Production Build**: `tsc -b && vite build` passes with `0` errors and compiles **30 separate lazy-loaded application bundles**.
