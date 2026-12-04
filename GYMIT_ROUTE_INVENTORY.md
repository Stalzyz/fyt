# GYMIT — Complete Route Inventory & Role Mapping

All routes audited from `routes/web.php`, `routes/auth.php`, and `routes/api.php`.

---

## 1. Public & Authentication Routes

| Route / URI | Name | Roles | Layout | Components / Notes |
|---|---|---|---|---|
| `GET /` | `home` | Guest / All | `layouts/landing.blade.php` (guest) or Role Dashboard (auth) | Public GYMIT OS Landing Page or redirects to role dashboard |
| `GET/POST /login` | `login` | Guest | `layouts/auth.blade.php` | Unified GYMIT Login card, password toggle, remember me |
| `GET/POST /register` | `register` | Guest | `layouts/auth.blade.php` | Gym Owner sign-up → redirects to `/onboarding` |
| `GET/POST /forgot-password` | `password.request` / `password.email` | Guest | `layouts/auth.blade.php` | Password reset request |
| `GET/POST /reset-password/{token}` | `password.reset` / `password.update` | Guest | `layouts/auth.blade.php` | New password submission |
| `GET/POST /verify-email` | `verification.notice` / `verification.send` | Auth (unverified) | `layouts/auth.blade.php` | Email verification prompt + POST resend |
| `GET/POST /confirm-password` | `password.confirm` | Auth | `layouts/auth.blade.php` | Sensitive action password confirmation |
| `GET/POST /login/otp` | `otp.show` / `otp.check` | Auth (2FA) | `layouts/auth.blade.php` | 6-digit TOTP authenticator verification (`auth/otp.blade.php`) |
| `POST /logout` | `logout` | Auth | — | Session termination |
| `GET /page/{slug}` | `page` | Public | `Pages/page.blade.php` | Terms, Privacy & custom CMS pages |

---

## 2. Role-Based Dashboards & Guided Onboarding

| Route / URI | Name | Roles | Layout | View |
|---|---|---|---|---|
| `GET /dashboard` | `dashboard` | Super Admin | `layouts/app.blade.php` | `dashboard/super_admin.blade.php` |
| `GET /dashboard` | `dashboard` | Owner, Manager, Staff | `layouts/app.blade.php` | `dashboard/index.blade.php` |
| `GET /dashboard` | `dashboard` | Coach (`trainer`) | `layouts/app.blade.php` | `dashboard/trainer.blade.php` |
| `GET /dashboard` | `dashboard` | Member (`trainee`) | `layouts/app.blade.php` | `dashboard/trainee.blade.php` |
| `GET/POST /onboarding/*` | `onboarding.*` | Owner, Admin | `layouts/app.blade.php` | `onboarding/index.blade.php` (8-step resumable wizard) |
| `POST /quick-create/{entity}` | `quick-create.store` | Owner, Staff, Coach | JSON API | Universal inline Quick-Create modal backend |

---

## 3. Front Desk & Core Gym Operations

| Route / URI | Name Pattern | Roles / Permissions | View Folder |
|---|---|---|---|
| `/trainees/*`, `POST /trainees-import` | `trainees.*` | `manage trainee`, Coach (assigned) | `resources/views/trainee/` |
| `/membership-renew/{id}`, `POST /membership-renew-store` | `membership.renew*` | Owner, Staff | `resources/views/membership/renew.blade.php` |
| `/attendances/*`, `/today-attendance`, `/bulk-attendance` | `attendances.*`, `today.attendance`, `bulk.attendance` | `manage attendance`, Coach, Member (own) | `resources/views/attendance/` |
| `/app/qr-attendance/*` | `qr.attendance.*` | `manage attendance`, `create attendance` | `resources/views/qr-attendance/` |
| `/classes/*`, `/classes/{id}/{type}/user-assign` | `classes.*` | `manage class`, Coach (assigned), Member | `resources/views/classes/` |
| `/contact/*`, `POST /contact/{id}/convert` | `contact.*` | `manage contact` (Owner, Staff) | `resources/views/contact/` |

---

## 4. Coaching & Training Modules

| Route / URI | Name Pattern | Roles / Permissions | View Folder |
|---|---|---|---|
| `/trainers/*` | `trainers.*` | `manage trainer` (Owner, Staff) | `resources/views/trainer/` |
| `/workouts/*`, `/today-workout` | `workouts.*`, `today.workout` | `manage workout`, Coach, Member (own) | `resources/views/workout/` |
| `/activity/*` | `activity.*` | `manage workout activity` | `resources/views/activity/` |
| `/nutrition-schedule/*` | `nutrition-schedule.*` | `manage nutrition schedule`, Coach, Member | `resources/views/nutrition_schedule/` |
| `/health-update/*` | `health-update.*` | `manage health update`, Coach, Member | `resources/views/health_update/` |

---

## 5. Revenue, Billing, Facility & Retail

| Route / URI | Name Pattern | Roles / Permissions | View Folder |
|---|---|---|---|
| `/membership/*` | `membership.*` | `manage membership` | `resources/views/membership/` |
| `/invoices/*`, `/invoice/{id}/payment/*` | `invoices.*`, `invoice.payment.*` | `manage invoice`, Member (own) | `resources/views/invoice/` |
| `/expense/*` | `expense.*` | `manage expense` | `resources/views/expense/` |
| `/types/*` | `types.*` | `manage finance type` | `resources/views/type/` |
| `/locker/*`, `/assign-locker*` | `locker.*`, `assign.locker*` | `manage locker` | `resources/views/locker/` |
| `/event/*`, `/event-type/*` | `event.*`, `event-type.*` | `manage event`, `manage event type` | `resources/views/event/`, `event_type/` |
| `/product/*`, `/product-booking/*` | `product.*`, `product-booking.*` | `manage product` | `resources/views/product/`, `product_booking/` |

---

## 6. Growth, Communication & Automation

| Route / URI | Name Pattern | Roles / Permissions | View Folder |
|---|---|---|---|
| `/app/automation/*` | `automation.*` | `manage automation` | `resources/views/automation/index.blade.php` |
| `/app/communication/whatsapp/*` | `communication.whatsapp.*` | `manage whatsapp` | `resources/views/communication/whatsapp/` |
| `/app/communication/email/templates*` | `communication.email.*` | `manage email templates` | `resources/views/communication/email/` |
| `/app/communication/logs` | `communication.logs` | `manage communication` | `resources/views/communication/logs/` |
| `/note/*` | `note.*` | `manage note` | `resources/views/note/` |
| `GET/POST /api/whatsapp/webhook` | `whatsapp.webhook.*` | Public webhook (signed) | API Controller |

---

## 7. Gym Setup, Administration & Super Admin

| Route / URI | Name Pattern | Roles / Permissions | View Folder |
|---|---|---|---|
| `/outlets/*` | `outlets.*` | Owner | `resources/views/outlet/index.blade.php` |
| `/users/*`, `/logged/history` | `users.*`, `logged.history` | `manage user`, Super Admin (Tenants) | `resources/views/user/`, `logged_history/` |
| `/role/*`, `/permission/*` | `role.*`, `permission.*` | `manage role` | `resources/views/role/`, `user_permission/` |
| `/category/*` | `category.*` | `manage category` | `resources/views/category/` |
| `/notification/*` | `notification.*` | `manage notification` | `resources/views/notification/` |
| `/settings/*` | `setting.*` | `manage * settings` | `resources/views/settings/` |
| `/subscriptions/*`, `/coupons/*` | `subscriptions.*`, `coupons.*` | Super Admin, Owner (`buy pricing packages`) | `resources/views/subscription/`, `coupon/` |
| `/homepage/*`, `/FAQ/*`, `/pages/*`, `/footerSetting`, `/authPage/*` | CMS routes | Super Admin (`manage Page/FAQ`) | `home_pages/`, `FAQ/`, `Pages/`, `auth_page/` |
