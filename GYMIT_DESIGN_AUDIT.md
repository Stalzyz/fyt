# GYMIT — Complete Application Design & UI/UX Audit

**Audit Scope**: Full repository inspection across `resources/views/` (138 Blade templates), `public/assets/css/`, `app/Http/Controllers/`, and `routes/`.  
**Architecture**: Laravel 9 + Blade + Bootstrap 5 (`pc-sidebar` / `pc-header` shell) + DataTables + ApexCharts + GYMIT Token Layer (`gymit-tokens.css` & `gymit-system.css`).

---

## 1. Executive Summary of Audit Findings

While the **GYMIT Dark SaaS Design System** (`#10131B` / `#191F2B` / `#39E600`, Inter typography, 4px spacing scale) is active on the Owner Dashboard, Super Admin Dashboard, Automation Studio, and recently upgraded Member/Coach/Class/Enquiry views, the repository still contains **critical visual, structural, and functional inconsistencies** across secondary roles, authentication, error pages, and legacy modules:

| Area | Current State | Severity | Key Inconsistencies Found |
|---|---|---|---|
| **Authentication Pages** (`auth/*`, `layouts/auth.blade.php`) | Legacy Berry light-era markup on dark tokens | **High** | Duplicate `<title>` tag; primary submit buttons styled as `btn-secondary` instead of `btn-primary` (`#39E600`); headings use `text-secondary` instead of `#FFFFFF`; no password visibility toggles; `auth/login.blade.php` remember checkbox lacks `name="remember"`; `auth/verify-email.blade.php` uses GET `<a>` link for POST `verification.send`; `auth/otp.blade.php` referenced by `OTPController@show` is **missing**; no custom dark `403`/`404`/`419`/`500` error pages. |
| **Coach & Member Dashboards** (`dashboard/trainer.blade.php`, `dashboard/trainee.blade.php`) | Legacy Berry template cards | **High** | Do not use `<x-gymit.stat-card>`, `<x-gymit.page-header>`, or GYMIT welcome/action bars; typo `"Assign Traner"` in Member dashboard; `HomeController@index` line 48 crashes with `500` when a member has no assigned coach (`User::find(0)->name`); missing tenant filter on `todayExpense` (line 58). |
| **Application Shell Header** (`admin/header.blade.php`) | Partially unified | **Medium** | Quick Create dropdown uses missing Tabler v2 icons (`ti-user-star`, `ti-calendar-plus`, `ti-id-badge`, `ti-message-plus`) causing blank icon gaps; profile menu says hardcoded `"Good Morning"` and lacks direct **Profile & Account Settings** link; no mobile bottom/compact affordance for Member role. |
| **Sidebar Navigation** (`admin/menu.blade.php`) | Upgraded to 6-group structure | **Low** | Consolidated into 6 operational groups with verified Tabler v1 icons (`Home`, `Front Desk`, `Coaching & Training`, `Revenue & Billing`, `Growth & Automation`, `Gym Setup`) and crisp group dividers. Needs role-aware footer profile/logout quick-strip and collapsed tooltips. |
| **Reusable Component Library** (`components/gymit/`) | Partial (6 components) | **Medium** | Has `stat-card`, `status-badge`, `empty-state`, `next-actions`, `quick-create-modal`, `communication-nav`. Missing shared `page-header`, `section-card`, `alert`, and `filter-bar` components, causing repeated inline header/card markup across modules. |
| **Legacy Listing & Form Views** (`membership`, `invoice`, `expense`, `attendance`, `workout`, `locker`, `event`, `product`, `user`, `role`, `settings`, `subscription`, `coupon`) | Mixed Bootstrap / Berry markup | **Medium** | Inconsistent primary button classes (`btn-secondary` vs `btn-primary`), inconsistent status badges (`bg-danger`/`text-bg-success` vs unified semantic palette), inconsistent table spacing and modal headers/footers. |

---

## 2. Page-by-Page Design Audit by Category

### A. Authentication & System Error Pages
- `layouts/auth.blade.php`: Fix duplicate `<title>`, unify GYMIT OS brand lockup, add consistent dark split/focused card shell, add password show/hide JS helper and submit loading state.
- `auth/login.blade.php`: Switch CTA to `btn-primary`, retain `old('email')`, fix `name="remember"`, add password toggle.
- `auth/register.blade.php`: Switch CTA to `btn-primary`, retain `old('name')`/`old('email')`, clean up terms checkbox typography, add password toggles.
- `auth/forgot-password.blade.php` & `auth/reset-password.blade.php`: Unify headings, `btn-primary` CTA, preserve token/email fields, add password toggles.
- `auth/verify-email.blade.php` & `auth/confirm-password.blade.php`: Convert resend link to proper POST form, add Logout option, unify styling.
- `auth/otp.blade.php`: Create missing 2FA OTP verification screen matching GYMIT design system.
- `errors/403.blade.php`, `404.blade.php`, `419.blade.php`, `500.blade.php`: Create dark GYMIT error states for Access Denied, Not Found, Session Expired, and Server Error.

### B. Role-Based Dashboards
- **Super Admin** (`dashboard/super_admin.blade.php`): Already uses GYMIT tokens & `<x-gymit.stat-card>`. Standardise header via `<x-gymit.page-header>` and add quick access to Transactions, Coupons & Settings.
- **Gym Owner / Admin / Staff** (`dashboard/index.blade.php`): Already uses GYMIT tokens, Setup Checklist, Smart Recommendations, and ApexCharts. Fix `todayExpense` tenant isolation in `HomeController.php`.
- **Coach / Trainer** (`dashboard/trainer.blade.php`): Full refactor to GYMIT design system with `<x-gymit.page-header>`, 4 `<x-gymit.stat-card>` KPIs (Assigned Members, Assigned Classes, Today's Workouts, Notice Board), and role-specific operational panels (Assigned Classes list & Quick Coaching Actions).
- **Member Portal** (`dashboard/trainee.blade.php`): Full refactor to GYMIT design system with `<x-gymit.page-header>`, live Membership Status card (Plan, Expiry, Lifecycle Badge), 4 `<x-gymit.stat-card>` KPIs (Assigned Coach, Enrolled Classes, Attendance Count, Open Invoices), and mobile-friendly Quick Portal Links (My Workouts, Diet Plan, Attendance, Invoices).

### C. Core Modules & Global CSS Consolidation
- Standardise `.btn-primary` (`#39E600` with `#081205` ink), `.btn-secondary` (`#202735` surface with `#303847` border), `.table` density & alignment, `.modal-content` / `.modal-header` / `.modal-footer`, `.form-control` / `.form-select` heights (`40px`), semantic `.badge` mappings (`.bg-success`, `.bg-warning`, `.bg-danger`, `.bg-info`, `.bg-secondary`, `.gm-badge--*`), and responsive breakpoints inside `public/assets/css/gymit-system.css` so every existing module inherits unified visual polish automatically without breaking legacy logic.
