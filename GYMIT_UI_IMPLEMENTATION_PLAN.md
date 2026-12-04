# GYMIT — Phased UI/UX Unification Implementation Plan

| Phase | Scope | Key Deliverables |
|---|---|---|
| **Phase 1 — Audit & Design Foundation** | Full view/route/CSS audit, token validation, documentation | `GYMIT_DESIGN_AUDIT.md`, `GYMIT_ROUTE_INVENTORY.md`, `GYMIT_DESIGN_SYSTEM.md`, `GYMIT_COMPONENT_LIBRARY.md`, `GYMIT_UI_IMPLEMENTATION_PLAN.md` |
| **Phase 2 — Shared Application Shell** | Sidebar 6-group structure + bottom user strip; Header icon fixes + time-aware greeting + Profile link; responsive shell polish | `resources/views/admin/menu.blade.php`, `resources/views/admin/header.blade.php`, `public/assets/css/gymit-system.css` |
| **Phase 3 — Core Reusable Component Library** | Add `<x-gymit.page-header>`, `<x-gymit.section-card>`, `<x-gymit.alert>`; expand `<x-gymit.status-badge>` coverage; unify global button/input/table/modal/badge CSS rules | `resources/views/components/gymit/*`, `public/assets/css/gymit-system.css` |
| **Phase 4 — Authentication & Error Pages** | Unify `layouts/auth.blade.php`, redesign all 6 auth pages, create missing `auth/otp.blade.php`, add dark `403`, `404`, `419`, `500` error pages | `resources/views/layouts/auth.blade.php`, `resources/views/auth/*`, `resources/views/errors/*` |
| **Phase 5 — Role-Based Dashboards** | Fix `HomeController.php` bugs (`traineeDetail` null crash + `todayExpense` tenant filter); redesign Coach (`dashboard/trainer.blade.php`) & Member (`dashboard/trainee.blade.php`) dashboards; align Super Admin & Owner dashboards | `app/Http/Controllers/HomeController.php`, `resources/views/dashboard/*` |
| **Phase 6 — Functional Modules Consolidation** | Global CSS & modal consistency across all modules + verified fixes on Membership, Member, Coach, Class, Enquiry, Invoice, Workout views | `public/assets/css/gymit-system.css`, module Blade views |
| **Phase 7 — Responsive & Accessibility Polish** | Mobile sidebar, touch-friendly controls, `focus-visible` rings, `prefers-reduced-motion`, zero horizontal overflow on tables/cards | `public/assets/css/gymit-system.css`, `public/assets/css/gymit-tokens.css` |
| **Phase 8 — Cross-Role QA & Automated Testing** | Compile-lint all updated Blade views, run PHPUnit across Super Admin, Owner, Staff, Coach, Member, Auth, and Error states, document results | `tests/Feature/GymitDesignSystemQaTest.php`, `GYMIT_UI_QA_REPORT.md` |
