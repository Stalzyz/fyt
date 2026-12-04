# GYMIT — Workflow Components & UI Architecture

This document inventories every reusable workflow component, view module, and frontend controller created or upgraded for the **GYMIT Guided Onboarding & Operational Workflow System**.

---

## 1. Universal Contextual Quick-Create System

Eliminates dead-end forms by allowing gym staff to create missing dependent entities inline without leaving or losing state in their current form or modal.

| Component | File Path | Purpose |
|---|---|---|
| Stacking Modal Partial | `resources/views/components/gymit/quick-create-modal.blade.php` | High-priority modal overlay (`z-index: 1090`) rendered globally in `layouts/app.blade.php` so it safely stacks above Bootstrap `.customModal` dialogs. |
| Frontend Controller | `public/assets/js/gymit-quick-create.js` | Listens for `[data-gm-quick-create="<entity>"]` triggers, renders dynamic entity fields, POSTs JSON to `/quick-create/{entity}`, injects the newly created `<option>` into every matching `data-target-select` (supporting single, multi-select, Select2, and repeater rows), and auto-selects it. |
| Backend Endpoint | `app/Http/Controllers/QuickCreateController.php` | Tenant-scoped (`parentId()`) JSON creation for `coach`, `category`, `outlet`, `membership_plan`, `finance_type`, and `exercise`. |

### Supported Inline Triggers Deployed Across Views

- **Members (`trainee/create`, `trainee/edit`, `trainee/index` CSV modal, `membership/renew`)**: `+ New Plan` (`membership_plan`), `+ Add Outlet` (`outlet`), `+ Add Coach` (`coach`), `+ Add Category` (`category`).
- **Coaches (`trainer/create`, `trainer/edit`)**: `+ Add Outlet` (`outlet`).
- **Classes (`classes/create`, `classes/edit`, `classes/user_assign`)**: `+ Create Coach Inline` (`coach`), `+ Add` (`category`, `outlet`).
- **Enquiries (`contact/index` Convert modal)**: `+ New Plan` (`membership_plan`).
- **Invoices (`invoice/create`)**: `+ New Billing Category` (`finance_type`).
- **Workouts (`workout/create`)**: `+ Create New Exercise Inline` (`exercise`).

---

## 2. Guided Onboarding & Operational Readiness

| Component | File Path | Purpose |
|---|---|---|
| Live Checklist Engine | `app/Services/SetupChecklistService.php` | Evaluates live database state across 8 gym milestones (6 core/recommended + 2 optional integrations), tracks `onboarding_current_step`, and computes a prioritized, dismissible Smart Next-Step Recommendation. |
| 8-Step Resumable Wizard | `resources/views/onboarding/index.blade.php` & `app/Http/Controllers/OnboardingController.php` | Guides new gym owners through Gym Profile → Primary Outlet → Membership Plans → Coaches & Staff → Members (manual or CSV) → First Class → Payments & Comms → Launch Readiness. Every step can be skipped or resumed at any time. |
| Dashboard Setup Checklist & Recommendations | `resources/views/dashboard/index.blade.php` & `app/Http/Controllers/HomeController.php` | Displays a persistent progress bar, interactive task checklist, and dismissible contextual next-step recommendation card directly on the Owner Overview. |
| Contextual Post-Save Next Actions | `resources/views/components/gymit/next-actions.blade.php` | Included in `resources/views/admin/content.blade.php`; renders guided next-step buttons immediately after creating a member, coach, membership plan, class, or converting an enquiry. |

---

## 3. Global Quick Create & Navigation Shell

- **Topbar `+ Quick Create` Menu** (`resources/views/admin/header.blade.php`): One-click access from any screen to Register Member, Add Coach, Create Class, Create Membership Plan, Log Enquiry, Create Invoice, and Record Attendance.
- **Operational Sidebar Navigation** (`resources/views/admin/menu.blade.php`): Reorganised around gym operational domains (`Overview`, `People`, `Memberships & Sales`, `Daily Operations`, `Business`, `Engagement`, `Administration`).

---

## 4. Upgraded Core Operational Views

- **Members**: `trainee/create.blade.php` & `trainee/edit.blade.php` (progressive disclosure, only Name & Email required), `trainee/index.blade.php` (lifecycle status badges via `TraineeDetail::lifecycleState()`, CSV Import modal, inline Enrol/Renew button, guided empty state), `trainee/show.blade.php` (contextual top operations bar & null-safe fields).
- **Memberships**: `membership/renew.blade.php` (upgraded to Assign / Enrol / Renew Membership modal with plan fees, start date default, and `Unpaid Invoice` vs `Payment Received — Mark Paid`).
- **Coaches**: `trainer/create.blade.php`, `trainer/edit.blade.php`, `trainer/index.blade.php` (guided empty state), `trainer/show.blade.php` (fixed `trainerPrefix()`, null-safe DOB, assigned classes table).
- **Classes**: `classes/create.blade.php`, `classes/edit.blade.php`, `classes/show.blade.php` (fixed encrypted edit URLs, fixed `start_time`/`end_time` rendering, capacity & occupancy display, fixed `delete user class` permission mismatch), `classes/index.blade.php` (guided empty state + status/capacity), `classes/user_assign.blade.php` (remaining spots badge, inline coach creation, trial/drop-in override checkbox).
- **Enquiries & Leads**: `contact/index.blade.php`, `contact/create.blade.php`, `contact/edit.blade.php` (pipeline stage badges, source, follow-up/trial dates, guided empty state, one-click Convert to Member modal).
- **Outlets**: `outlet/index.blade.php` & `app/Http/Controllers/OutletController.php` (multi-branch management workspace).
