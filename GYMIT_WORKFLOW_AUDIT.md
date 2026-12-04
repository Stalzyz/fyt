# GYMIT — Complete Application Workflow Audit

## 1. Architecture Summary

- **Backend**: Laravel (PHP 8.x) monolithic MVC with Blade server-rendered templates, AJAX modal partials (`#customModal`), and JSON endpoints for the Automation Studio.
- **Auth & RBAC**: Laravel session auth + `spatie/laravel-permission` roles (`super admin`, `owner`, `trainer`, `trainee`, plus custom staff roles scoped by `parent_id`).
- **Multi-Tenancy Pattern**:
  - Core legacy modules (`users`, `trainee_details`, `trainer_details`, `memberships`, `classes`, `class_schedules`, `attendances`, `invoices`, `expenses`, `categories`, `types`, `workouts`, `nutrition_schedules`, `settings`) isolate data via `parent_id = parentId()` (where `parentId()` returns the organisation owner's `users.id`).
  - Newer Automation & Outlet tables (`outlets`, `whatsapp_*`, `email_*`, `automation_*`) isolate data via `organization_id = parentId()` using the `BelongsToOrganization` trait.

---

## 2. Module-by-Module Audit (All 23 Modules)

| # | Module | Controller / Models | Who Uses It | Hard Dependencies Today | What Happens When Missing / Broken |
|---|--------|---------------------|-------------|-------------------------|------------------------------------|
| 1 | **Dashboard** | `HomeController` | Owner, Super Admin, Coach, Member | Counts from `User`, `InvoicePayment`, `Expense` | Brand-new owner sees `0 / 0 / $0 / $0` with zero setup guidance or next-step prompts. |
| 2 | **Organisation Settings** | `SettingController`, `Setting` | Owner, Super Admin | `settings` key-value rows (`parent_id`) | Spread across multiple tabs; no guided first-run gym profile setup. |
| 3 | **Outlets / Branches** | `Outlet` model (`outlets` table) | Owner | Organisation (`users.id`) | **Backend-only orphan**: `outlets` table & `Outlet` model exist, but **no controller, routes, or UI** exist to create or assign outlets. |
| 4 | **Staff Management** | `UserController`, `RoleController` | Owner | `Role` (`parent_id`) | Owner must manually create a Spatie Role in `Roles & Permissions` before adding a receptionist/manager. |
| 5 | **Coach / Trainer Management** | `TrainerController`, `User`, `TrainerDetail` | Owner, Staff | `Subscription` limit, `Classes` (optional) | Checks `can('create user')` instead of `can('create trainer')`; forces `dob`, `gender`, manual password; crashes if `Notification` row is missing. |
| 6 | **Members** | `TraineeController`, `User`, `TraineeDetail` | Owner, Staff, Coach | **Requires `Category` AND `Membership` AND `dob`/`age`/`gender`/`fitness_goal`** | **Critical blocker**: Owner cannot register a member without first creating a Tag (`Category`) and a Membership Plan. No CSV import. |
| 7 | **Membership Plans** | `MembershipController`, `Membership` | Owner, Staff | Optional `Classes` | Works standalone, but flash message erroneously says `"Member successfully created."` and `find()` lacks `parent_id` check. |
| 8 | **Member Memberships (Enrolment)** | `TraineeController@membershipRenewal*` | Owner, Staff | `User` (trainee), `Membership`, `Type` (`Membership Fees`) | Fused into Member Create; renewal endpoint (`membership.renew`) is hidden and `Invoice` numbering is not scoped by `parent_id`. |
| 9 | **Classes & Class Schedules** | `ClassesController`, `Classes`, `ClassSchedule` | Owner, Staff, Coach | `Trainer`, `Trainee`, `Type` (`Class Fees`) | Crashes if `days` is empty (`count(null)`), crashes on `classes/show` Edit button (`decrypt()` mismatch), and `classes/show` displays `12:00 AM` due to `$schedule->start_date` typo (column is `start_time`). No capacity field. |
| 10 | **Class Bookings** | `ClassesController@userAssign*`, `ClassAssign` | Owner, Staff | `Classes`, `User`, `Type` (`Class Fees`) | During `ClassesController@store`, enrolling a trainee **fatally crashes** (`$classFeeType->id` on null) if `Type('Class Fees')` does not exist. No capacity or duplicate-booking check. |
| 11 | **Attendance** | `AttendanceController`, `QrAttendanceController`, `Attendance` | Owner, Staff, Coach, Member | `User` (member/coach) | Dropdown lists all `parent_id` users (including staff/trainers) labeled as "Select Trainee"; no membership eligibility warning. |
| 12 | **Enquiries / CRM** | `ContactController`, `Contact` | Owner, Staff | None | **Broken tenant scoping**: queries `where('parent_id', Auth::id())` instead of `parentId()`, hiding staff-logged enquiries from the owner. No status, follow-up date, or **Convert to Member** flow. |
| 13 | **Trial Bookings** | Not present as separate table | Owner, Staff | Enquiries / Classes | Not connected to `Contact` enquiries; staff must manually re-type prospect details. |
| 14 | **Payments** | `InvoiceController@invoicePayment*`, `PaymentController` | Owner, Staff | `Invoice` | Payment recording works per invoice, but payment gateway setup is buried in Settings. |
| 15 | **Invoices** | `InvoiceController`, `Invoice`, `InvoiceItem` | Owner, Staff, Member | `User` (trainee), **`Type` (`type='invoice'`)** | Creating an invoice fails/blocks if no Finance `Type` exists; no inline `+ Add Fee Type`. |
| 16 | **Expenses** | `ExpenseController`, `Expense` | Owner, Staff | **`Type` (`type='expense'`)** | Requires pre-creating an Expense Type under `Revenue -> Categories`. |
| 17 | **Workout Plans** | `WorkoutController`, `Workout`, `WorkoutActivity` | Owner, Coach, Member | `User`/`Classes`, **`WorkoutActivity`** | Exercise dropdown is empty until owner/coach populates `Exercises` (`activity.index`). Tenant `orWhere` query in `index()` lacks grouping parentheses. |
| 18 | **Diet / Nutrition Plans** | `NutritionScheduleController`, `NutritionSchedule` | Owner, Coach, Member | `User` (trainee) | Standalone per member, but not linked as a contextual action from Member Onboarding. |
| 19 | **Communication / WhatsApp** | `WhatsAppSettingsController`, `WhatsAppTemplateController` | Owner | Meta WABA credentials | Properly gated behind Meta verification & template sync. |
| 20 | **Email** | `EmailTemplateController`, `NotificationController` | Owner | SMTP settings | Two separate concepts (`Notification` system emails vs `EmailTemplate` automation templates). |
| 21 | **Automation** | `AutomationController`, `AutomationEngine` | Owner | Real GYMIT events, WA/Email templates | Full 4-part Visual Studio implemented; depends on active templates to publish. |
| 22 | **Reports** | `HomeController` charts | Owner, Super Admin | `InvoicePayment`, `Expense` | Basic monthly income/expense chart on dashboard. |
| 23 | **Member Portal** | `HomeController` (`trainee` branch) | Member (`trainee`) | Assigned trainer, classes, workouts | Accessible when member logs in with their `trainee` credentials. |

---

## 3. Prioritised Audit Findings

| ID | Priority | Finding | Impact |
|----|----------|---------|--------|
| **AUD-01** | **P0 (Critical)** | Member creation (`TraineeController@store`) hard-requires `category`, `membership_plan`, `membership_start_date`, `dob`, `age`, `gender`, and `fitness_goal`. | New gym owner cannot register a member without leaving the form to configure 2 other modules first. |
| **AUD-02** | **P0 (Critical)** | `ClassesController@store` crashes on `$classFeeType->id` when assigning a member if `Type('Class Fees')` wasn't manually created, and crashes on `count($request->days)` if schedules are omitted. | Class creation fails with HTTP 500 for new gyms. |
| **AUD-03** | **P0 (Critical)** | `classes/show.blade.php` passes unencrypted `$classes->id` to `classes.edit` (expects `encrypt($id)`) and reads `$schedule->start_date` instead of `$schedule->start_time`. | Clicking Edit on Class Details crashes; all schedules show `12:00 AM`. |
| **AUD-04** | **P0 (Critical)** | Cross-tenant ID lookups (`Model::find($id)` without `where('parent_id', parentId())`) in `TraineeController`, `TrainerController`, `MembershipController`, `ClassesController`, `AttendanceController`, `InvoiceController`, `ContactController`. | Tenant isolation vulnerability on direct ID/encrypted-ID manipulation. |
| **AUD-05** | **P1 (High)** | `Outlet` model & `outlets` table exist in DB with zero UI/controller/routes, and no `outlet_id` association on members, coaches, or classes. | Multi-branch / outlet setup cannot be completed in UI. |
| **AUD-06** | **P1 (High)** | Zero onboarding wizard or data-driven setup checklist after owner registration (`RegisteredUserController@store`). | Owners land on a blank dashboard with no guidance on sequence or dependencies. |
| **AUD-07** | **P1 (High)** | No inline Quick-Create modals (`+ Add Coach`, `+ Add Category`, `+ Add Membership Plan`, `+ Add Outlet`, `+ Add Fee Type`) inside dependent forms. | Constant context-switching and lost form state. |
| **AUD-08** | **P1 (High)** | `ContactController` scopes by `Auth::id()` instead of `parentId()` and has no Enquiry status, trial/follow-up tracking, or 1-click **Convert to Member** flow. | Receptionist enquiries are hidden from owners and must be re-typed manually to register a member. |
| **AUD-09** | **P2 (Medium)** | Null `$notification` crashes in `TraineeController@store`, `TrainerController@store`, and `ClassesController@store` when assigning properties (`$notification->password = ...`). | HTTP 500 if notification templates were deleted or unseeded. |
| **AUD-10** | **P2 (Medium)** | Permission check mismatches (`TraineeController@store` & `TrainerController@store` check `create user`; `ClassesController@update` & `InvoiceController@update` check `create ...`). | Staff roles with granular permissions get blocked unexpectedly. |
