# GYMIT — Entity & Operational Dependency Map

## 1. Current vs Target Dependency Graph

### Current (Broken / Tightly Coupled) Creation Order
```text
Owner Registers
  ├── Must discover Workspace → Tags (Category) ─────────┐
  ├── Must discover Revenue → Categories ("Class Fees") ─┼──► Otherwise Member / Class / Invoice creation blocks or 500s
  └── Must create Membership Plan ───────────────────────┘
        └── Only THEN can Register a Member (fused with Membership Enrolment)
```

### Target (Guided & Decoupled) Operational Graph
```text
Organisation (Owner User: parentId())
 ├── Gym Profile Settings (Name, Currency, Timezone, Phone, Address, Hours)
 ├── Outlets (outlets.organization_id)  [Optional / Auto-defaulted]
 ├── Categories & Finance Types         [Auto-seeded defaults + Inline Quick-Create]
 ├── Staff & Coaches (trainer)          [Independent creation → Optional Class Assignment]
 ├── Membership Plans (memberships)     [Quick-start templates + Independent creation]
 ├── Enquiries / Leads (contacts)       [Follow-up → Trial → 1-Click Convert to Member]
 ├── Members (trainee + trainee_details)[Independent creation OR CSV Import; Membership optional at registration]
 │    ├── Member Membership Enrolment   [Assign/Renew Plan → Auto-calculates Expiry → Creates Invoice]
 │    ├── Assigned Coach                [Optional at registration or later]
 │    ├── Workout & Nutrition Plans     [Contextual actions from Member Profile]
 │    └── Attendance Check-ins          [QR or Manual; surfaces membership status]
 └── Classes (classes + class_schedules)[Draft or Active; Capacity; Inline +Coach / +Category / +Outlet]
      └── Class Bookings (class_assigns)[Checks duplicates & capacity; auto-creates Class Fee invoice safely]
```

---

## 2. Detailed Relationship Verification

| Parent Entity | Child / Dependent Entity | Foreign Key / Link | Required at Creation? | Resolution Strategy |
|---------------|--------------------------|--------------------|-----------------------|---------------------|
| **Organisation (`users.id`)** | All tenant tables | `parent_id` or `organization_id` | **Yes (Strict)** | Enforced server-side via `parentId()` — never trusted from request input. |
| **Outlet (`outlets.id`)** | Coaches, Members, Classes | `outlet_id` (UUID, nullable) | **No (Optional)** | Nullable foreign reference; inline `+ Add Outlet` available anywhere outlets are selectable. |
| **Category (`categories.id`)** | Member (`trainee_details.category`), Classes (`classes.category_id`) | Integer ID (nullable / `0`) | **No (Decoupled)** | Made optional on Member & Class creation + inline `+ Add Category` modal. |
| **Membership Plan (`memberships.id`)** | Member (`trainee_details.membership_plan`) | Integer ID (`0` = no active plan) | **No (Decoupled)** | Member can be saved as **Registered (No Plan)** and enrolled immediately after or later via Enrol modal + inline `+ Add Plan`. |
| **Coach (`users.id` type=`trainer`)** | Classes (`class_assigns`), Members (`trainer_assign`) | Integer ID | **No (Decoupled)** | Class can be saved as `draft` without a coach, or coach can be created inline via `+ Add New Coach` without leaving Create Class. |
| **Class (`classes.id`)** | Schedules (`class_schedules`), Bookings (`class_assigns`) | `classes_id` | **Class first** | Schedules can be added inline during class creation or later; bookings check capacity (`classes.capacity`) and prevent duplicates. |
| **Finance Type (`types.id`)** | `invoice_items.type_id`, `expenses.expense_type` | Integer ID | **Auto-resolved** | Auto-create/find `'Membership Fees'` and `'Class Fees'` safely via `firstOrCreate` scoped to `parentId()`, plus inline `+ Add Fee Category`. |
| **Enquiry (`contacts.id`)** | Converted Member (`contacts.converted_user_id`) | Nullable integer ID | **No** | 1-click **Convert to Member** pre-fills/creates the Member record inside a DB transaction, preserving enquiry history and preventing duplicate email creation. |
