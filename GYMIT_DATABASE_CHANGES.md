# GYMIT — Database Changes

All schema enhancements are strictly additive and backwards-compatible (nullable columns or safe defaults), implemented in a single reversible migration:

- **Migration File**: `database/migrations/2026_12_04_120000_enhance_gymit_operational_workflows.php`

---

## 1. Schema Additions by Table

### `outlets`
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `address` | `string` | `nullable` | Branch street address |
| `phone` | `string(50)` | `nullable` | Branch reception / contact phone |
| `operating_hours` | `string` | `nullable` | Daily operating hours (e.g. `5:30 AM - 10:30 PM`) |
| `manager_id` | `unsignedBigInteger` | `nullable` | Optional assigned branch manager user ID |
| `is_active` | `boolean` | `default(true)` | Active/archived branch flag |

### `trainee_details`
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `outlet_id` | `uuid` (indexed) | `nullable` | Primary gym branch assigned to the member |
| `emergency_contact` | `string` | `nullable` | Member emergency contact name & phone |

### `trainer_details`
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `outlet_id` | `uuid` (indexed) | `nullable` | Primary branch assigned to the coach |
| `availability` | `string` | `nullable` | Coach shift / working hours summary |

### `classes`
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `outlet_id` | `uuid` (indexed) | `nullable` | Branch where the class is hosted |
| `category_id` | `unsignedBigInteger` (indexed) | `nullable` | Optional training category link |
| `capacity` | `unsignedInteger` | `nullable` | Maximum member booking capacity (`null` = unlimited) |
| `status` | `string(30)` | `default('active')` | Publishing state (`active` or `draft`) |

### `contacts` (Enquiries & Leads)
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `status` | `string(40)` (indexed) | `default('new')` | Pipeline stage (`new`, `follow_up`, `trial_booked`, `converted`, `lost`) |
| `source` | `string(80)` | `nullable` | Acquisition source (e.g. `Walk-in`, `WhatsApp`, `Website`) |
| `follow_up_date` | `date` | `nullable` | Scheduled sales follow-up date |
| `trial_date` | `date` | `nullable` | Scheduled trial workout date |
| `converted_user_id` | `unsignedBigInteger` (indexed) | `nullable` | Linked `users.id` after converting enquiry to member |

---

## 2. Settings Keys Used (Existing `settings` Table)

No new table was required for onboarding progress tracking; tenant-scoped (`parent_id = $orgId`) rows in `settings` store:
- `onboarding_current_step` (`1`–`8`) — Last active wizard step for resumable onboarding.
- `dismissed_recommendations` (JSON array) — Keys of smart dashboard recommendations dismissed by the owner.
- `company_name`, `app_name`, `company_phone`, `company_email`, `company_address`, `business_type`, `timezone`, `CURRENCY`, `CURRENCY_SYMBOL`, `operating_hours` — Gym profile configuration.

## 3. Portability Fix
- Replaced raw MySQL-only `INSERT ... ON DUPLICATE KEY UPDATE` calls in `app/Helper/helper.php` (`DefaultBankTransferPayment`) and `app/Http/Controllers/OnboardingController.php` (`saveSetting`) with Laravel's query builder `DB::table('settings')->updateOrInsert(...)`, ensuring compatibility with MySQL 8+ and SQLite test databases.
