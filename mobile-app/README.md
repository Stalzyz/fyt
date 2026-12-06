# Bengrid Mobile App (`mobile-app/`)

Cross-platform **iOS & Android** mobile application for **Bengrid** (`https://bengrid.grekam.in`), powered by the existing Laravel backend (`routes/api.php` + Laravel Sanctum token authentication).

## Recommended Stack
- **Framework:** React Native + Expo (TypeScript) — single codebase for iOS & Android, fast OTA updates, native camera QR scanner (`expo-camera`), push notifications (`expo-notifications`), and secure token storage (`expo-secure-store`).
- **Backend API:** Laravel Sanctum (`POST /api/v1/auth/login`, bearer token auth, role-scoped endpoints for Member, Coach, and Gym Owner).
- **Theme:** Bengrid Dark Charcoal (`#141517` / `#202226`) + Amber (`#F7AC2B`) + Inter / Space Grotesk.

## Planned Modules
1. **Member Mode**
   - Membership card & days-left validity
   - Instant Outlet QR Code Check-In scanner
   - Attendance history & streak
   - Assigned Workout Plans & Diet / Nutrition Schedules
   - Class schedule & bookings
   - Invoices & payment history
2. **Coach Mode**
   - Assigned members & today's sessions
   - Workout / diet plan view & attendance
3. **Gym Owner / Staff Mode**
   - Live daily KPIs (check-ins, collections, expiring plans)
   - Quick Member lookup & Enquiry follow-ups
   - QR scanner for front-desk check-ins

## Next Steps
1. Scaffold Expo project inside `mobile-app/` (`npx create-expo-app@latest . --template blank-typescript`).
2. Add Laravel Sanctum mobile API endpoints in `routes/api.php` (`/api/v1/...`).
3. Configure push notifications (Firebase Cloud Messaging / Expo Push) and EAS Build for Play Store (`.aab`) & App Store (`.ipa`).
