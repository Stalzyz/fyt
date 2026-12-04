# GYMIT — Guided Gym Setup & Onboarding Flow

## 1. Entry Points & Persistence

- **Automatic First-Run Trigger**: Newly registered `owner` accounts see the **Welcome to GYMIT** setup banner & interactive checklist on the Dashboard, with a primary CTA to launch the **Guided Gym Setup Wizard** (`/onboarding`).
- **Non-Blocking Design**: Owners are **never trapped** inside the wizard. Every step supports **Save & Continue**, **Skip for now**, and **Return to Dashboard**, and progress is retained automatically.
- **Single Source of Truth**: Step completion is computed dynamically from **real database records** scoped to `parentId()` (`SetupChecklistService`), supplemented only by non-record preferences (such as dismissed recommendations or wizard step bookmark in `settings`).

---

## 2. 8-Step Guided Setup Wizard (`/onboarding`)

### Step 1 — Gym Profile *(Core)*
- **Fields**: Gym / Company Name, Contact Phone, Business Email, Address, Website (optional), Business Type (`Independent Gym`, `Fitness Studio`, `Personal Training Centre`, `Multi-Outlet Chain`), Timezone, Currency Symbol & Code, Operating Hours, Logo (optional).
- **Persistence**: Saves into `settings` (`parent_id = parentId()`).
- **Completion Criterion**: `company_name` (or `app_name`) and `CURRENCY_SYMBOL` configured.

### Step 2 — First Outlet / Branch *(Core)*
- **Fields**: Outlet Name, Address, City, Country, Phone, Operating Hours, Timezone.
- **Persistence**: `outlets` table (`organization_id = parentId()`). Updates existing primary outlet if already created instead of duplicating.
- **Completion Criterion**: At least 1 `Outlet` exists for `organization_id = parentId()`.

### Step 3 — Membership Plans *(Core)*
- **Quick-Start Templates** *(clearly marked as 1-click templates until saved)*:
  - Monthly Membership (`monthly`)
  - Quarterly Membership (`quarterly`)
  - Half-Yearly Membership (`half_yearly`)
  - Annual Membership (`yearly`)
  - Custom Plan
- **Fields**: Plan Name, Duration (`package`), Price (`amount`), Joining Fee / Notes.
- **Completion Criterion**: At least 1 `Membership` exists for `parent_id = parentId()`.

### Step 4 — Coaches & Staff *(Recommended)*
- **Role Selector**: Coach / Trainer (`trainer`) or Staff role (`Manager`, `Receptionist`, `Sales Executive`, `Accountant` — auto-creating the tenant Spatie role with appropriate permissions if needed).
- **Fields**: Name, Email, Mobile Number, Specialisation / Qualification, Assigned Outlet, Working Hours / Availability, Optional Password (auto-generates secure temporary password if omitted so the record is created immediately without waiting for login).
- **Completion Criterion**: At least 1 Coach (`type = 'trainer'`) exists for `parent_id = parentId()`.

### Step 5 — First Members (Manual or CSV Import) *(Core)*
- **Option A — Quick Manual Registration**: Full Name, Email, Mobile Number, Gender (optional), Assigned Outlet (optional), Optional Membership Plan + Start Date (can be left blank to register member first!).
- **Option B — CSV Bulk Import**: Upload `.csv`, preview & validate rows, detect duplicate emails, import valid rows inside safe per-row validation, and display a clear summary + failed-row report.
- **Completion Criterion**: At least 1 Member (`type = 'trainee'`) exists for `parent_id = parentId()`.

### Step 6 — First Class *(Recommended)*
- **Guided Class Builder**: Class Name (with quick suggestions: Yoga, Strength Training, HIIT, CrossFit, Zumba, Personal Training), Category (with inline `+ Add Category`), Assigned Coach (with inline `+ Add Coach`), Outlet, Capacity, Days of Week, Start & End Time, Status (`active` or `draft`).
- **Completion Criterion**: At least 1 `Classes` record exists for `parent_id = parentId()`.

### Step 7 — Connect Operations Checklist *(Overview)*
- Live verification table grouping items into:
  - **Core Operations**: Gym Profile, First Outlet, Membership Plans, Coaches, Members.
  - **Recommended**: Classes & Schedules, Payment Settings.
  - **Optional / Advanced**: WhatsApp Cloud API, Email Automation.

### Step 8 — Finish Setup
- Displays *"Your gym workspace is ready!"* with direct launch actions:
  - Go to Dashboard
  - Add More Members / Import CSV
  - Create a Class
  - Invite Staff / Coach
