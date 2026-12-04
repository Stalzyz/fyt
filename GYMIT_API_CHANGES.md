# GYMIT — API & Route Changes

All new and modified routes are protected by `auth` and `XSS` middleware, and strictly enforce organisation tenant scoping via `parentId()` (`BelongsToOrganization` for `outlets`).

---

## 1. Guided Onboarding Routes (`OnboardingController`)

| Method | URI | Route Name | Purpose |
|---|---|---|---|
| `GET` | `/onboarding` | `onboarding.index` | Render 8-step resumable setup wizard (supports `?step=1..8`). |
| `POST` | `/onboarding/profile` | `onboarding.profile` | Save Gym Profile (`company_name`, contact details, currency, timezone). |
| `POST` | `/onboarding/outlet` | `onboarding.outlet` | Create or update primary gym outlet/branch. |
| `POST` | `/onboarding/plan` | `onboarding.plan` | Create or update a membership plan during onboarding. |
| `POST` | `/onboarding/team` | `onboarding.team` | Add a coach (`trainer`) or staff member (`manager`, `receptionist`, `sales`, `accountant`). |
| `POST` | `/onboarding/member` | `onboarding.member` | Register a member (with optional membership plan & auto-invoice). |
| `POST` | `/onboarding/class` | `onboarding.class` | Create a class with optional coach, capacity, outlet, and weekly schedule. |
| `POST` | `/onboarding/dismiss-recommendation` | `onboarding.dismiss_recommendation` | Persist dismissal of a smart dashboard recommendation (`JSON` or redirect). |

---

## 2. Universal Quick-Create JSON Endpoint (`QuickCreateController`)

| Method | URI | Route Name | Response Format |
|---|---|---|---|
| `POST` | `/quick-create/{entity}` | `quick-create.store` | `200 JSON`: `{ "ok": true, "id": <id>, "label": "<display label>", "entity": "<entity>" }` |

### Supported `{entity}` Values

1. `coach` — Validates `name`, `email` (unique); creates `User` (`type=trainer`), assigns tenant `trainer` role, creates `TrainerDetail`. Checks `create trainer || create user` permission and subscription `trainer_limit`.
2. `category` — Validates `title`; creates or returns `Category` scoped to `parentId()`.
3. `outlet` — Validates `name`, optional `address`, `city`, `phone`; creates `Outlet` scoped to `organization_id = parentId()`.
4. `membership_plan` — Validates `title`, `package`, `amount`; creates `Membership` scoped to `parentId()`.
5. `finance_type` — Validates `title`, `type` (`invoice|expense`); creates `Type` scoped to `parentId()`.
6. `exercise` — Validates `title`; creates `WorkoutActivity` scoped to `parentId()`.

---

## 3. Outlets & Branches Routes (`OutletController`)

| Method | URI | Route Name | Purpose |
|---|---|---|---|
| `GET` | `/outlets` | `outlets.index` | List organisation outlets with branch details. |
| `POST` | `/outlets` | `outlets.store` | Create a new outlet scoped to `parentId()`. |
| `PUT` | `/outlets/{id}` | `outlets.update` | Update an outlet (404 if outside tenant). |
| `DELETE` | `/outlets/{id}` | `outlets.destroy` | Delete an outlet (404 if outside tenant). |

---

## 4. Enhanced Core Operational Routes

| Method | URI | Route Name | Key Behavioural Changes |
|---|---|---|---|
| `POST` | `/register` | `register` | Newly registered gym owners now redirect to `route('onboarding.index')` instead of an empty dashboard. |
| `POST` | `/trainees` | `trainees.store` | Decoupled hard dependencies: only `name` and `email` are required; `membership_plan`, `category`, `dob`, `phone_number`, `password`, and `outlet_id` are optional. Validates all optional foreign IDs belong to `parentId()`. Auto-provisions `'Membership Fees'` billing `Type` when a plan is chosen. |
| `POST` | `/trainees-import` | `trainees.import` | New CSV bulk member import with duplicate email skipping, optional default membership plan, and optional outlet assignment. |
| `POST` | `/membership-renew-store` | `membership.renew.store` | Supports enrolling members with no prior plan, optional `payment_status=paid` (creates `InvoicePayment` and marks invoice `paid`), and auto-provisions `'Membership Fees'` `Type`. |
| `POST` | `/classes` | `classes.store` | Supports `capacity`, `category_id`, `outlet_id`, `status` (`active|draft`), optional schedules (draft-safe), end-time > start-time validation, capacity enforcement, and auto-provisions `'Class Fees'` `Type`. |
| `POST` | `/classes/{id}/{type}/user-assign` | `classes.user.assign.store` | Enforces tenant ownership, duplicate booking prevention, class capacity limits, and member eligibility (blocks inactive/expired members unless `allow_unsubscribed=1` override is checked). |
| `POST` | `/contact/{id}/convert` | `contact.convert` | Transactionally converts an enquiry into a `User` (`type=trainee`) + `TraineeDetail` (+ optional `Membership` & `Invoice`), preserves enquiry record (`status=converted`, `converted_user_id`), and prevents duplicate user creation. |
