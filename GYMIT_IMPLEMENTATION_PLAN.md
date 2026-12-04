# GYMIT — Phased Implementation Plan

## Guiding Principles
1. **Zero Breaking Changes**: Keep all existing route names, URLs, Spatie permissions, and database data intact.
2. **Decouple Creation, Connect Follow-Through**: Allow independent creation of Coaches, Members, Membership Plans, Outlets, and Classes, then surface 1-click contextual links for enrolment, assignment, and billing.
3. **Real Data Only**: Every checklist status, dropdown option, and recommendation is computed from live tenant-scoped database queries (`parentId()`).

---

## Implementation Phases

### Phase A — Safe Database Migration & Backend Hardening
1. Create additive migration `2026_12_04_120000_enhance_gymit_operational_workflows.php`:
   - Extend `outlets` with nullable `address`, `phone`, `operating_hours`, `manager_id`, `is_active`.
   - Add nullable `outlet_id` to `trainee_details`, `trainer_details`, and `classes`.
   - Extend `classes` with `category_id` (nullable), `capacity` (nullable int), and `status` (`active` / `draft`, default `'active'`).
   - Extend `contacts` (Enquiries) with `status` (`new`, `follow_up`, `trial_booked`, `converted`, `lost`), `source`, `follow_up_date`, `trial_date`, `converted_user_id` (nullable).
   - Make `trainee_details.fitness_goal` nullable.
2. Fix `Membership::calculateExpiryDate()` null safety.
3. Fix tenant scoping (`where('parent_id', parentId())`), permission checks, null-notification guards, and `Type::firstOrCreate` (`Membership Fees` / `Class Fees`) across `TraineeController`, `TrainerController`, `MembershipController`, `ClassesController`, `ContactController`, `AttendanceController`, `InvoiceController`, and `WorkoutController`.

### Phase B — Universal Inline Quick-Create System (`/quick-create/{entity}`)
1. Build `QuickCreateController` with tenant-safe, permission-checked JSON endpoints for inline creation of:
   - `coach` (Trainer)
   - `category` (Member/Class Category)
   - `outlet` (Branch)
   - `membership_plan` (Membership Plan)
   - `finance_type` (Invoice/Expense Category)
   - `exercise` (Workout Activity)
2. Build reusable JS + modal component (`public/assets/js/gymit-quick-create.js` + `<x-gymit.quick-create-modal />`) that opens a lightweight modal over any active form, saves via AJAX, appends & selects the new `<option>` (including Select2 support!), and preserves 100% of existing form inputs.

### Phase C — Guided Onboarding Wizard, CSV Member Import & Dashboard Setup Checklist
1. Build `SetupChecklistService` computing real completion state & smart next-step recommendations from live tenant DB counts.
2. Build `OnboardingController` (`/onboarding`) implementing the 8-step Guided Gym Setup Wizard (Gym Profile, Outlet, Membership Plans with 1-click templates, Coaches & Staff, Manual + CSV Member Import, First Class, Operations Checklist, Finish).
3. Build `OutletController` (`/outlets`) so owners can manage branches anytime after onboarding.
4. Upgrade Owner Dashboard (`dashboard/index.blade.php` + `HomeController@index`) with the live **Setup Progress Checklist (`X of 7`)** and **Smart Next-Step Recommendation** card.

### Phase D — Connected Core Operational Workflows & Navigation
1. **Member Onboarding & Enrolment**: Decoupled Add Member form + CSV Import modal + standalone **Enrol / Assign Membership** modal from Member Index & Member Show + rich contextual actions bar on Member Show.
2. **Class & Booking Workflow**: Fix `classes/show.blade.php` bugs (`encrypt($classes->id)` + `start_time`/`end_time`), add Capacity & Draft/Active support, enforce duplicate & capacity checks + membership eligibility warnings in `userAssignStore`, and add inline `+ Add Coach` / `+ Add Category` / `+ Add Outlet` buttons in `classes/create` & `classes/edit`.
3. **Enquiry-to-Member Conversion**: Upgrade `ContactController` & `resources/views/contact/` into **Enquiries & Leads** with status pills, follow-up/trial dates, and 1-click **Convert to Member** inside a DB transaction.
4. **Navigation & Global Quick Actions**: Organise `admin/menu.blade.php` into intuitive gym categories and add a global **+ Quick Create** dropdown in `admin/header.blade.php`.

### Phase E — Automated Feature Tests & Final Documentation
1. Configure PHPUnit test suite (SQLite in-memory test harness) covering Scenarios A–F (Brand-new owner journey, inline coach creation for class, member without membership -> later enrolment, enquiry conversion, strict multi-tenant isolation, and resumable onboarding).
2. Produce `GYMIT_WORKFLOW_COMPONENTS.md`, `GYMIT_API_CHANGES.md`, `GYMIT_DATABASE_CHANGES.md`, and `GYMIT_TEST_RESULTS.md`.
