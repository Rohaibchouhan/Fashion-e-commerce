# Phase 3A — Implementation Planning & Dependency Analysis (Rev. 3A.5)

**Project:** WearDay Fashion E-Commerce (`G:\Fashion e-commerce`)  
**Stack:** Laravel `12.72.0` (PHP `8.2.12`) + Next.js `16.4.6` (React `19.3.0`, Node `v24.16.0`) + MariaDB `10.4.32`  
**Mode:** Documentation-only; no implementation  
**Date:** 2026-12-05

## Revision History

| Version | Date | Scope | Key Changes |
|---|---|---|---|
| **3A.0** | 2026-12-05 | Initial Phase 3A Plan | Defined 5 milestones, 13-controller reconciliation, 6 confirmed client requirements, and initial estimates. |
| **3A.1** | 2026-12-05 | Technical Review & Hardening | Added **Technical Risks and Preconditions**; corrected `dashboard.view` & `syncWithoutDetaching` RBAC impact; specified refund outbox/crash recovery, Bank Transfer reservation-expiry handling, OTP enumeration/compatibility rules, Return upload orphan cleanup, Reverb TLS/missed-event recovery, Git 472-entry staging plan, milestone-inline test sequencing, and separated effort breakdown. |
| **3A.2** | 2026-12-05 | Final Implementation Readiness Review | Unified Return Photo storage on **private `local` disk**; verified live MariaDB RBAC state (`8` roles, `23` permissions, `admin@wearday.com`); added Refund Crash-Recovery Scenarios A–E; added disposable-clone migration verification sequence; replaced global approval blocking with **milestone-specific gates**; separated Manual QA & Contingency in estimates (`144–195h`). |
| **3A.3** | 2026-12-05 | Final Plan Corrections & Execution Baseline | Added complete **Matrix A (Existing)** & **Matrix B (Proposed)** RBAC tables across all **13** unprotected controllers; added atomic **Refund Reconciliation Lease** (`reconciliation_token`, `reconciliation_started_at`, `reconciliation_lease_until`) and 5-state lifecycle; added Bank Transfer **`payment_received_stock_unavailable`** exception workflow; aligned **12-step Migration Execution Gate**; updated readiness classifications (`DESIGN REVIEWED`); added **M1 — Explicit Implementation Approval Checklist**. |
| **3A.4** | 2026-12-05 | Final Consistency Correction | Reconciled all milestone estimates in Section 3 and Section 9 with the **144–195h** 5-category baseline in Section 14.6; aligned testing responsibilities across Sections 3, 8, and 9; aligned Section 12 execution order with milestone-specific gates. |
| **3A.5** | 2026-12-05 | Final Estimate Reconciliation & Refund Dispatch Safety | Decomposed every Section 3 task into Engineering, Auto Tests, Manual QA, Infra, and Contingency (eliminating mixed-estimate ambiguity while preserving **144–195h**); clarified Bank Transfer separation of Payment Verification vs. Inventory Commitment vs. Fulfillment Authorization; added atomic **Refund Dispatch Ownership** (`dispatch_token`, `dispatch_started_at`, `dispatch_lease_until`) on `requested` attempts separate from reconciliation ownership. |

---

## 1. Executive Summary

This plan sequences the remediation of WearDay from its current audited state (472 uncommitted working-tree changes, `1` pending migration on `fashion_ecommerce`, `20` passing PHPUnit tests, `0` core commerce/auth/RBAC tests, failing `npm run build` and `npm run lint`, and untested live workflows) to a production-ready release.

Work is organized into **five sequential milestones**:
1. **Milestone 1 — Security & Financial Integrity** (`ISS-03`, `ISS-04`, `ISS-16`, `ISS-07`)
2. **Milestone 2 — Infrastructure Foundations** (`ISS-01`, `ISS-06`, `ISS-05`, `ISS-10`, `ISS-15`)
3. **Milestone 3 — Six Client-Confirmed Features** (`ISS-12`: Contact, Newsletter, Email Activation OTP, Bank Transfer, Real-Time Notifications, Return Photo Uploads)
4. **Milestone 4 — Commerce & Payment Integration** (`ISS-02`, `ISS-11`, `ISS-13`)
5. **Milestone 5 — Production Build & Final QA** (`ISS-08`, `ISS-09`, `ISS-14`, Chrome E2E verification)

**Estimated Engineering + QA + Infra Effort:** **144–195 hours** (preliminary, non-binding planning range; see Section 14.6 for separated breakdown and risk unknowns).

---

## 2. Baseline Revalidation & Corrected Issue Register

### Revalidation Findings Since Phase 2C
1. **Reconciliation of "12 Unprotected Modules" vs. "13 Controllers":**
   - `routes/web.php` has **13 unprotected Admin controllers** lacking both route `permission:` middleware and controller-level checks:
     1. `DashboardController` (`/admin`)
     2. `ProductController` (`/admin/products*`)
     3. `CategoryController` (`/admin/categories*`)
     4. `BrandController` (`/admin/brands*`)
     5. `InventoryController` (`/admin/inventory*`)
     6. `ShippingController` (`/admin/shipping*`)
     7. `ReturnController` (`/admin/returns*`)
     8. `CustomerController` (`/admin/customers*`)
     9. `CouponController` (`/admin/coupons*`)
     10. `CmsController` (`/admin/cms/*`)
     11. `SettingController` (`/admin/settings*`)
     12. `ActivityLogController` (`/admin/activity-logs`)
     13. `EmailLogController` (`/admin/email-logs`)
   - Phase 2 grouped `CategoryController` + `BrandController` and `ActivityLogController` + `EmailLogController`, yielding 11–12 module rows across 13 controllers.
2. **New Seeder Discrepancy (`payments.manage`):** `RolePermissionSeeder.php` seeds `payments.view`, `refunds.process`, and `refunds.retry` (`23` permissions total), **but does not seed `payments.manage`**, even though `routes/web.php` and `PaymentController::authorizePaymentAction()` enforce `payments.manage`. Non-super-admin finance staff cannot record COD collections or issue refunds until `payments.manage` is seeded or aligned.
3. **Return Photo Upload Revalidation:** `Api\V1\Returns\ReturnController::store()` only validates `'items.*.images' => 'nullable|array'` (string URLs) and `ReturnService::createReturnRequest()` stores URLs in `return_images`; neither accepts multipart `UploadedFile`s yet.
4. **Broadcasting & Channels Revalidation:** `routes/channels.php` already defines `customer.{id}` and `admin.orders`, **but** `.env` has `BROADCAST_CONNECTION=log`, and no Reverb/Pusher server or frontend Echo client is installed.
5. **Working Tree:** `472` uncommitted `git status` entries preserved untouched.

### Corrected Issue Register

| ID | Validated Sev. | Summary | Milestone |
|---|---|---|---|
| **ISS-02** | **P0** | Live Stripe/PayPal sandbox & webhook flows unverified (`Http::fake()` only) | M4 |
| **ISS-03** | **P0** | `PaymentRefundService` executes external HTTP inside `DB::transaction()` with `lockForUpdate()`; no `UNKNOWN` state or reconciliation | M1 |
| **ISS-04** | **P0** | 13 admin controllers lack route/controller permission checks; `payments.manage` missing from `RolePermissionSeeder` | M1 |
| **ISS-01** | **P1** | Migration `2026_12_05_100000` is `Pending` on `fashion_ecommerce` | M2 |
| **ISS-05** | **P1** | Local `.env` (`APP_ENV=local`, `APP_DEBUG=true`) must be hardened for staging/prod | M2 |
| **ISS-06** | **P1** | `MAIL_MAILER=log`, `QUEUE_CONNECTION=database` without worker/cron | M2 |
| **ISS-07** | **P1** | Demo/simulator UI exposed (`RealtimeSimulator`, login prefill, `"Simulated Token"`, `+14.2%` badge) | M1 |
| **ISS-08** | **P1** | `npm run build` fails at `/new-arrivals` when Laravel API is offline | M5 |
| **ISS-09** | **P1** | 24 test files & CI deleted in `7d4922c` | M5 |
| **ISS-10** | **P1** | Hardcoded `192.168.100.106` / `localhost` in `.env`, `cors.php`, `next.config.ts` | M2 |
| **ISS-12** | **P1/P2** | Six client-confirmed features incomplete/mocked | M3 |
| **ISS-11** | **P2** | Wishlist frontend uses `localStorage` fake IDs instead of `/api/v1/wishlist` | M4 |
| **ISS-13** | **P2** | `order-confirmation/[orderId]` hardcodes `"Order Placed • Payment Pending"` | M4 |
| **ISS-16** | **P2** | `bootstrap/app.php` `api/*` CSRF exemption (conditional same-origin cookie risk) | M1 |
| **ISS-14** | **P3** | `npm run lint` fails (`116` errors, `102` warnings) | M5 |
| **ISS-15** | **P3** | Uncommitted repo restructuring + `scratch/` scripts | M2 |

---

## 3. Five Implementation Milestones

### Milestone 1 — Security & Financial Integrity (Est: 25–35 hrs: 14–18h Eng, 8–12h Auto Tests, 1–2h Manual QA, 2–3h Contingency)

1. **Admin RBAC & Seeder Alignment (`ISS-04`)**
   - *Current State:* 13 admin controllers lack permission checks; `payments.manage` not in `RolePermissionSeeder`.
   - *Files/Routes:* `routes/web.php`, `app/Http/Controllers/Admin/*.php`, `database/seeders/RolePermissionSeeder.php`, `permissions` & `permission_role` tables.
   - *Backend Work:* Apply `permission:` middleware to all 13 controller route groups and add controller-level checks. **Role-Impact Rule:** `RolePermissionSeeder` (`7` staff roles: `super_admin`, `admin`, `store_manager`, `product_manager`, `order_manager`, `customer_support`, `inventory_manager`) must grant `dashboard.view` to **all 7 staff roles** (or keep `/admin` open to `admin.staff` while gating revenue KPIs by `payments.view`) so non-super-admin staff do not hit `403` on login redirect. Seed `payments.manage` and `logs.view` using `syncWithoutDetaching()` so custom production role assignments are never overwritten.
   - *Automated Tests (Inline in M1):* Restore `AdminPermissionSecurityTest` + `AdminAccessTest` on `fashion_ecommerce_test` **during M1** (positive + negative `403` tests for every role/module).
   - *Manual Verification:* Log in as restricted staff in Chrome and attempt direct URL navigation to `/admin/settings`, `/admin/products`, `/admin/coupons`, `/admin/customers`.
   - *Estimate:* `8–10 hrs` (`5–6h` Eng + `3–4h` Auto Tests).

2. **Durable Refund Transaction Boundaries & Reconciliation (`ISS-03`)**
   - *Current State:* `PaymentRefundService::refundPayment()` calls `$gateway->processRefund()` inside `DB::transaction()` with `lockForUpdate()`.
   - *Files/Tables:* `app/Services/Payments/PaymentRefundService.php`, `app/Services/Payments/StripeGateway.php`, `PayPalGateway.php`, `routes/console.php`, `payments`, `payment_transactions`, `refunds`, new `refund_attempts` / `payment_outbox` (or status columns).
   - *Backend Work:* Split into 3 phases: (a) TX1 locks `payment`, validates remaining balance, persists `refund_attempts` (`pending`) + `idempotency_key`, commits; (b) dispatch HTTP refund outside TX; (c) TX2 records `succeeded`/`failed`/`unknown` and updates `payment`/`order`. Add `ecommerce:reconcile-refunds` command for `unknown` outcomes.
   - *Frontend Work:* None (Admin Refund UI shows `unknown` status + safe retry button).
   - *DB Changes:* Migration for `refund_attempts` (with unique `idempotency_key`) and `unknown` enum/status support.
   - *External Deps:* Stripe/PayPal refund & lookup APIs.
   - *Risks:* Double refund on timeout if idempotency key is not persisted *before* HTTP call.
   - *Dependencies:* None.
   - *Acceptance Criteria:* Zero DB row locks held during HTTP calls; HTTP timeout marks attempt `unknown` and prevents blind duplicate refund; reconciliation recovers verified state.
   - *Automated Tests (Inline in M1):* Restore `InventoryRaceConditionTest` + `CheckoutTest` **before** payment changes, and run concurrent refund + timeout-simulation tests in `RefundReliabilityTest` on `fashion_ecommerce_test` **during M1**.
   - *Manual Verification:* Trigger sandbox refund and verify attempt/status in `/admin/refunds`.
   - *Estimate:* `10–14 hrs` (`6–8h` Eng + `4–6h` Auto Tests).

3. **Demo/Simulator Removal & Conditional CSRF Hardening (`ISS-07`, `ISS-16`)**
   - *Current State:* `<RealtimeSimulator />` in `ClientProviders`; `/auth/login` pre-fills credentials + Quick Demo button; `/auth/forgot-password` has `"Simulated Token"`; `dashboard.blade.php:23` hardcodes `+14.2%`; `bootstrap/app.php` exempts all `api/*` from CSRF.
   - *Work:* Remove demo/simulator UI from production builds (or gate behind `NODE_ENV !== 'production'` where appropriate, removing hardcoded `+14.2%` completely); scope `api/*` CSRF exemption cleanly so Bearer-token APIs stay stateless while cookie-authenticated admin/web routes enforce CSRF.
   - *Estimate:* `4–6 hrs` (`3–4h` Eng + `1–2h` Auto Tests).
   *(Plus M1 Manual QA `1–2h` and Contingency `2–3h` = **25–35 hrs** total.)*

---

### Milestone 2 — Infrastructure Foundations (Est: 17–23 hrs: 4–6h Eng, 2–3h Auto Tests, 1h Manual QA, 8–11h Infra, 2h Contingency)

1. **Dev/Staging Migration Sync & Staged Git Commits (`ISS-01`, `ISS-15`):**
   - *Git Breakdown:* `472` uncommitted entries consist of `403` move deletions (`287` `backend/*`, `116` Next.js root files), `5` modified config files, untracked root Laravel + `public/` + `docs/`, and `12` `scratch/` artifacts. **Never run a blanket `git add -A`**. Stage in logical commits: (1) directory move, (2) `FooterLink` CMS + favicons, (3) `2026-12-05` payment architecture, (4) `docs/`, while excluding `scratch/` and `.env`.
   - *Migration Safety:* Follow the **12-step Migration Execution Gate** in Section 14.4 (`2026_12_05_100000` alters `orders.payment_status` and `payments.status` ENUMs on MySQL/MariaDB). Steps 1–9 (disposable clone `migrate`/`rollback`/`migrate` + `fashion_ecommerce_test` parity) are mandatory prerequisites before Step 12 (`fashion_ecommerce` execution). Never test rollback on `fashion_ecommerce`.
   - *Estimate:* `3–5 hrs` (`1–2h` Eng + `1–2h` Infra + `1h` Auto Test).
2. **SMTP, Queue Worker & Scheduler (`ISS-06`)**
   - *Work:* Configure `MAIL_MAILER=smtp` (Mailtrap/SES/Postmark/host SMTP), Supervisor/systemd `php artisan queue:work --tries=3`, and cron `* * * * * php artisan schedule:run` for `ecommerce:release-expired-reservations`, `ecommerce:cancel-expired-orders`, `ecommerce:check-low-stock`, `blog:publish-scheduled`, and `ecommerce:reconcile-refunds`. Update `EmailLog` listener/mailable tracking to log `sent`/`failed`.
   - *Estimate:* `6–8 hrs` (`2–3h` Eng + `3–4h` Infra + `1h` Auto Test).
3. **Production Environment, CORS, Sanctum & Image Domains (`ISS-05`, `ISS-10`)**
   - *Work:* Replace hardcoded `192.168.100.106` in `.env`, `config/cors.php`, `config/sanctum.php`, and `resources/js/next.config.ts` `images.remotePatterns` with environment-driven production hostnames; set `APP_ENV=production`, `APP_DEBUG=false`.
   - *Estimate:* `5–6 hrs` (`1h` Eng + `4–5h` Infra, incl. hosting setup).
   *(Plus M2 Manual QA `1h` and Contingency `2h` = **17–23 hrs** total.)*

---

### Milestone 3 — Six Client-Confirmed Features (Est: 55–74 hrs: 35–47h Eng, 10–13h Auto Tests, 3–4h Manual QA, 2–3h Infra, 5–7h Contingency)

*(Detailed acceptance criteria, security constraints, and inline feature tests on `fashion_ecommerce_test` in Sections 5, 8, and 13. All 6 feature test suites must be created and pass during M3 before moving to M4.)*
1. **Contact Backend:** Migration `contact_messages`, `ContactController` (`POST /api/v1/contact` with rate limiting), Admin view/status, Mailable notification, wire `resources/js/app/contact/page.tsx`. *(Est: `5–7 hrs` = `4–5h` Eng + `1–2h` Auto Tests)*
2. **Newsletter Backend:** Migration `newsletter_subscribers` (with consent timestamp & unsubscribe token), `NewsletterController` (`POST /api/v1/newsletter/subscribe`, `GET /unsubscribe`), wire `FooterNewsletter`. *(Est: `4–6 hrs` = `3–4h` Eng + `1–2h` Auto Tests)*
3. **Email Activation OTP:** Migration `email_verification_otps` (hashed OTP, `expires_at`, `attempts`, `resend_count`), `AuthController` endpoints (`verify-otp`, `resend-otp`), `AccountActivationMail`, wire `resources/js/app/auth/activation/page.tsx` and enforce verification policy. *(Est: `8–11 hrs` = `6–8h` Eng + `2–3h` Auto Tests)*
4. **Bank Transfer Workflow:** Replace `BankGateway` stub with manual/offline settlement flow: Admin bank details config (`payment_providers`), customer bank instructions + reference + proof upload (`POST /api/v1/payments/bank-proof`), Admin verify/reject UI (`Admin\PaymentController`) separating **Payment Verification**, **Inventory Commitment**, and **Fulfillment Authorization**, explicit **`payment_received_stock_unavailable`** exception workflow, and full audit log. *(Est: `13–16 hrs` = `10–13h` Eng + `3h` Auto Tests)*
5. **Real-Time Notifications:** Configure Laravel Reverb (or Pusher), `BROADCAST_CONNECTION=reverb`, `laravel-echo` + `pusher-js` in Next.js, private channel auth (`routes/channels.php`), replace `RealtimeService` mock bus with real Echo subscriptions. *(Est: `12–15 hrs` = `8–10h` Eng + `2h` Auto Tests + `2–3h` Infra)*
6. **Return Photo Uploads:** Add `POST /api/v1/returns/upload-image` or multipart `ReturnController::store()` handling (`image|mimes:jpg,jpeg,png,webp`, max `5MB`, max `5` files per item, `getimagesize()` check), store on **private `local` disk** (`Storage::disk('local')` -> `storage/app/private/returns/{rma}/...`), serve via authorized customer/admin routes (`GET /api/v1/returns/{rma}/images/{image}`, `GET /admin/returns/{return}/images/{image}`), wire `resources/js/app/account/returns/new/page.tsx`, and render in Admin Return show view. *(Est: `5–8 hrs` = `4–7h` Eng + `1h` Auto Tests)*
*(Plus M3 Manual QA `3–4h` and Contingency `5–7h` = **55–74 hrs** total.)*

---

### Milestone 4 — Commerce & Payment Integration (Est: 22–30 hrs: 10–14h Eng, 6–8h Auto Tests, 2–3h Manual QA, 2h Infra, 2–3h Contingency)

1. **Live Stripe & PayPal Sandbox Verification (`ISS-02`):** Configure real sandbox keys in `/admin/payments/providers`, test Stripe Checkout redirect + `verify-return` + `stripe listen` webhook signature verification, test PayPal sandbox order + capture + webhook, verify test/live isolation, and run `PaymentSystemTest` (sandbox) on `fashion_ecommerce_test`. *(Est: `10–13 hrs` = `4–6h` Eng + `4–5h` Auto Tests + `2h` Sandbox Infra)*
2. **Order Confirmation Status Fix (`ISS-13`):** Update `resources/js/app/order-confirmation/[orderId]/page.tsx` to render dynamic `order.paymentStatus` (`paid` vs `pending` vs `awaiting_verification`) instead of hardcoded `"Order Placed • Payment Pending"`, with Order Confirmation tests. *(Est: `2–3 hrs` = `1–2h` Eng + `1h` Auto Tests)*
3. **Wishlist Backend Wiring (`ISS-11`):** Remove fake `["prod-1","prod-4","prod-9"]` seed in `wishlist-store.ts`; wire `WishlistService` and `useWishlistStore` to `/api/v1/wishlist` for authenticated users (and clean guest fallback), with Wishlist API tests. *(Est: `6–8 hrs` = `5–6h` Eng + `1–2h` Auto Tests)*
*(Plus M4 Manual QA `2–3h` and Contingency `2–3h` = **22–30 hrs** total.)*

---

### Milestone 5 — Production Build & Final QA (Est: 25–33 hrs: 9–12h Eng, 6–8h Auto Tests, 6–8h Manual QA, 2h Infra, 2–3h Contingency)

1. **Decouple `next build` from Live API (`ISS-08`):** Mark API-dependent SSR pages (`new-arrivals`, `best-sellers`, `sale`, `about`, `footer`) `force-dynamic` or add safe build-time fallback so `npm run build` succeeds offline. *(Est: `3–4 hrs` Eng)*
2. **ESLint Cleanup (`ISS-14`):** Resolve `116` ESLint errors (`no-explicit-any`, `set-state-in-effect`) and `102` warnings. *(Est: `6–8 hrs` Eng)*
3. **Restore Remaining Core Regression Suite & CI (`ISS-09`):** Create/restore and execute remaining `AuthTest`, `CartTest`, `ProductCatalogTest`, `OrderManagementTest`, `ReviewTest`, and full regression suite on `fashion_ecommerce_test` (MySQL/MariaDB only — M1, M3, and M4 tests are created/restored and executed during their respective milestones) + `.github/workflows/ci.yml`. *(Est: `6–8 hrs` Auto Tests)*
4. **Full Chrome E2E Verification & Final Deployment Prep:** Execute all 8 Customer & Admin workflows in Chrome against seeded staging environment (`6–8h` Manual QA + `2h` Infra). *(Est: `8–10 hrs`)*
*(Plus M5 Contingency `2–3h` = **25–33 hrs** total.)*

---

## 4. Dependency Map

```text
M1 (RBAC, Refund Durability, Demo Removal) ──┐
M2 (Migrations, SMTP/Queue/Cron, Prod Env) ──┼──▶ M3 (6 Confirmed Features: OTP/Contact/Newsletter need SMTP; Bank/Return uploads need Storage; Realtime needs Reverb)
                                             └──▶ M4 (Live Stripe/PayPal Sandbox, Wishlist, Confirmation UI)
M1 + M2 + M3 + M4 ──────────────────────────────▶ M5 (next build, ESLint, Restored PHPUnit + CI, Chrome E2E)
```

---

## 5. Acceptance Criteria for the Six Client-Confirmed Features

1. **Contact Backend:** `POST /api/v1/contact` validates `name`, `email`, `topic`, `message`, optional `order_number`; throttled (e.g., `5/min`); persists to `contact_messages`; dispatches queued admin email; frontend `/contact` shows real API errors/success ticket ID.
2. **Newsletter Backend:** `POST /api/v1/newsletter/subscribe` validates email, records explicit `consented_at` + `consent_source` + `ip_address` (no implied marketing consent without form submission/checkbox), handles duplicate emails idempotently, generates `unsubscribe_token`, and provides `GET /api/v1/newsletter/unsubscribe`.
3. **Email Activation OTP:** Generates cryptographically random 6-digit OTP; **stores only `Hash::make($otp)` (never plaintext)** with 15-minute `expires_at`, max 5 verification attempts, and rate-limited resend; sends via queued Mailable; verifies & marks `email_verified_at` / `status = active`.
4. **Bank Transfer:** Admin configures bank name, account title, IBAN/account number, instructions; customer selects Bank Transfer, receives order reference, uploads payment proof (`jpg/png/pdf`, max 5MB); **proof submission sets status to `awaiting_verification` and NEVER auto-marks order `paid`**. Admin approval strictly separates **Payment Verification** (bank received funds), **Inventory Commitment** (stock reserved/deducted), and **Fulfillment Authorization** (order permitted to proceed). Only when stock is confirmed available can Admin approve (`paid` + commit inventory + authorize fulfillment) or reject (with reason). If genuine payment is verified after reservation expiry and stock is unavailable, record payment as received (`payment_status = paid`), set order to **`payment_received_stock_unavailable`**, keep fulfillment blocked (`fulfillment_status = unfulfilled`), do **not** attempt an impossible inventory commitment, and require an authorized, explicitly recorded Admin resolution — never auto-cancel, auto-refund, auto-substitute, or auto-fulfill.
5. **Real-Time Notifications:** Private channels (`customer.{id}`, `admin.orders`) enforce user/staff authorization in `routes/channels.php` (**never broadcast to unauthorized users**); Laravel Reverb/Pusher broadcasts `OrderStatusUpdatedEvent` / `ReturnStatusUpdatedEvent`; Next.js Echo client updates notification bell & order status live without `<RealtimeSimulator />`.
6. **Return Photo Uploads:** Accepts only `jpg,jpeg,png,webp` (validated via MIME + `getimagesize()` + Laravel `image` rule), max `5MB` per file, max `5` files per return item; stores on **private `local` disk** (`storage/app/private/returns/{rma}/...`, **never public**); served exclusively via authorized customer (`user_id === auth->id`) and admin (`returns.view`) endpoints; `try/catch` deletes stored files if DB persistence fails; deletes stored files when a return request or image is deleted; renders in customer return detail & admin return inspection.

---

## 6. Database & Migration Plan
1. Execute the **12-step Migration Execution Gate** (Section 14.4) for `2026_12_05_100000_upgrade_multi_provider_payment_architecture` (steps 1–9 on disposable clone + `fashion_ecommerce_test` are mandatory prerequisites before step 12 on `fashion_ecommerce`).
2. Add new migrations in M1/M3: `refund_attempts` (with `reconciliation_token`, `reconciliation_started_at`, `reconciliation_lease_until`) in M1; `contact_messages`, `newsletter_subscribers`, `email_verification_otps`, and `bank_transfer_proofs` / `payment_received_stock_unavailable` status support in M3.
3. Run `RolePermissionSeeder` (updated with `payments.manage` and `logs.view` via `firstOrCreate` + `syncWithoutDetaching()`) idempotently.

---

## 7. Security & Payment Risk Plan (No Live Money in Testing)
- **Sandbox Only:** All M4 tests use Stripe Test Mode (`sk_test_...`) and PayPal Sandbox (`api-m.sandbox.paypal.com`); `TestGateway` remains blocked when `APP_ENV=production`.
- **Webhooks:** Verify raw-body HMAC-SHA256 (Stripe) and PayPal webhook signature headers; deduplicate via `payment_webhook_events` unique `(provider, event_id)`; validate amount & currency against `orders.total`.
- **Idempotency & Refunds:** Persist `idempotency_key` before external HTTP calls; move `PaymentRefundService` HTTP calls outside `DB::transaction()`; handle timeouts as `unknown` + reconcile via `ecommerce:reconcile-refunds`.
- **Status Consistency:** Only verified webhook/return capture, COD collection confirmation, or Admin Bank Transfer approval transitions `payment_status` to `paid` and commits `StockReservation`s.

---

## 8. Automated & Manual QA Strategy (Test Sequencing)
- **Database Rule:** All PHPUnit tests MUST run against MySQL/MariaDB `fashion_ecommerce_test` (`phpunit.xml`). **SQLite (`:memory:`) and `fashion_ecommerce` are strictly prohibited for tests.**
- **Milestone-Inline Sequencing:**
  - **M1:** `AdminPermissionSecurityTest`, `AdminAccessTest`, `InventoryRaceConditionTest`, `CheckoutTest`, `RefundReliabilityTest`.
  - **M3:** Feature tests for Contact, Newsletter, Email Activation OTP (hash/expiry/cooldown/concurrency/enumeration), Bank Transfer (proof/approval/expiry/duplicate-guard), Real-Time channel auth, and Return Photo Uploads (MIME/size/auth/cleanup).
  - **M4:** `PaymentSystemTest` (sandbox verification), Wishlist API tests, Order Confirmation tests.
  - **M5:** Full regression suite (`AuthTest`, `CartTest`, `ProductCatalogTest`, `OrderManagementTest`, `ReviewTest`), `.github/workflows/ci.yml`, and Chrome E2E across all 8 Customer & Admin workflows.

---

## 9. Estimated Effort & Assumptions (Preliminary, Non-Binding Planning Ranges)

| Work Category | M1 | M2 | M3 | M4 | M5 | Total |
|---|---|---|---|---|---|---|
| **1. Engineering Implementation** | 14–18h | 4–6h | 35–47h | 10–14h | 9–12h | **72–97h** |
| **2. Automated Testing** | 8–12h | 2–3h | 10–13h | 6–8h | 6–8h | **32–44h** |
| **3. Manual QA (incl. Chrome E2E)** | 1–2h | 1h | 3–4h | 2–3h | 6–8h | **13–18h** |
| **4. Infrastructure & Deployment** | — | 8–11h | 2–3h | 2h | 2h | **14–18h** |
| **5. Contingency (Unknowns)** | 2–3h | 2h | 5–7h | 2–3h | 2–3h | **13–18h** |
| **Milestone Total** | **25–35h** | **17–23h** | **55–74h** | **22–30h** | **25–33h** | **144–195h** |

- **External & Client Dependencies (Excluded from Developer Hours):** Stripe/PayPal sandbox & live keys, SMTP credentials, VPS/Node+PHP+Reverb hosting, and milestone-specific client decisions in Section 14.5.
- **Unknowns That Could Increase Estimate:** Hosting provider lacking Node.js/Reverb daemon support (requiring static export or Pusher migration), complex Bank Transfer expired-stock re-reservation conflicts, or unexpected regressions uncovered when restoring the 24 deleted test files.

---

## 13. Technical Risks and Preconditions

1. **Admin RBAC (`13` Controllers & Existing Staff Safety):**
   - `PaymentController` (`authorizeView`, `authorizePaymentAction`, `authorizeManage`) and `RefundController` already enforce controller-level checks; the 13 remaining controllers (`Dashboard`, `Product`, `Category`, `Brand`, `Inventory`, `Shipping`, `Return`, `Customer`, `Coupon`, `Cms`, `Setting`, `ActivityLog`, `EmailLog`) do not.
   - Introducing `dashboard.view` without assigning it to all 7 staff roles in `RolePermissionSeeder` would lock out `store_manager`, `product_manager`, `order_manager`, `customer_support`, and `inventory_manager` on login. Use `syncWithoutDetaching()` when seeding `payments.manage` and `logs.view`.
2. **Refund Reliability & Crash Recovery:**
   - Local `idempotency_key` does **not** guarantee provider-side idempotency unless persisted *before* the HTTP call and transmitted via `Idempotency-Key` (Stripe) / `PayPal-Request-Id` (PayPal).
   - Lifecycle: `refund_attempts` (`requested -> dispatched -> succeeded | failed | unknown`). Timeouts/network errors transition to `unknown` (never blindly retried); `ecommerce:reconcile-refunds` queries provider refund/payment status and resolves `unknown` attempts.
3. **Bank Transfer & Inventory Reservation Lifecycle (`payment_received_stock_unavailable` Exception):**
   - **Three Distinct Approval Gates:** Admin Bank Transfer handling must separate: (1) **Payment Verification** (confirms bank received funds), (2) **Inventory Commitment** (confirms stock can be reserved/committed), and (3) **Fulfillment Authorization** (permits order to proceed).
   - Normal flow: `OrderStatus::PLACED` + `PaymentStatus::PENDING` -> customer uploads proof (`payment_status = awaiting_verification`) -> Admin verifies payment & commits inventory (`paid`, `fulfillment_status = unfulfilled` ready to fulfill) or rejects (`failed` / resubmission allowed). **Proof upload never marks `paid`.**
   - Reservation hold: Bank Transfer orders use an extended hold window (e.g., 48–72h) or exempt `awaiting_verification` orders from the 60-min `ecommerce:cancel-expired-orders` cron.
   - **Genuine Payment Received, Stock Unavailable Scenario:** If a customer places a Bank Transfer order, sends payment, uploads proof, the reservation expires, another customer buys the remaining stock, and Admin then verifies the bank payment was genuinely received:
     1. **Payment Verification:** Record verified incoming payment (`payment_status = paid`, `paid_at = now()`, `verified_by`, bank reference) **without** attempting an impossible inventory commitment.
     2. **Block Fulfillment:** Set order status to **`payment_received_stock_unavailable`** (`fulfillment_status = unfulfilled`); **fulfillment authorization is blocked**.
     3. **Optional Recheck:** Atomically recheck inventory (`lockForUpdate()`); only if stock is genuinely available can inventory be re-reserved/committed.
     4. **Explicitly Recorded Manual Resolution:** Do **not** automatically cancel, refund, substitute, or fulfill. Escalate to an authorized Admin (`orders.update_status` + `payments.manage`) who explicitly records one resolution: (a) hold for restock & re-reserve, (b) customer-approved replacement, or (c) initiate full refund via `PaymentRefundService` / manual bank refund (`payment_status = refunded`, `order.status = cancelled`).
     5. Lock `Payment` row (`WHERE status != 'paid'`) to prevent duplicate approvals; log every transition, actor, and resolution in `order_status_histories` and `activity_logs`.
4. **Email Activation OTP:**
   - Generate 6-digit CSPRNG OTP (`random_int`), store `Hash::make($otp)`, 15-min `expires_at`, max 5 attempts, 60s resend cooldown, and `lockForUpdate()` during verification to prevent concurrent double-activation.
   - Return generic responses on resend/register to prevent email enumeration; grandfather existing `active` customers (`email_verified_at IS NOT NULL`); rely on queued Mailables + `EmailLog` failure tracking for SMTP recovery.
5. **Return Photo Uploads:**
   - Multipart upload (`POST /api/v1/returns/upload-image` or `multipart/form-data` on `POST /api/v1/returns`), validated via `image|mimes:jpg,jpeg,png,webp|max:5120`, max `5` files per item, verified with `getimagesize()`.
   - Store on **private `local` disk** (`Storage::disk('local')` -> `storage/app/private/returns/{rma}/...`, verified in `config/filesystems.php`) served via authorized controller routes (`user_id === auth->id` or `admin.staff` with `returns.view`), **not** unauthenticated public URLs; wrap DB creation in `try/catch` to delete stored files if DB persistence fails, and delete files on return item/image removal.
6. **Real-Time Notifications (Laravel Reverb):**
   - Requires Supervisor-managed `php artisan reverb:start`, Nginx/reverse-proxy TLS (`wss://`), private channel auth in `routes/channels.php` (`customer.{id}`, `admin.orders` with `returns`/`orders` permission check), and frontend Echo reconnect handling.
   - WebSockets are **delivery optimization only**: every notification must persist in the `notifications` table first so missed events during disconnects are recovered via `GET /api/v1/notifications` on reconnect.
7. **Preconditions Before M1 Implementation Begins:**
   - Database backup (`mysqldump`) of `fashion_ecommerce` taken; `fashion_ecommerce_test` verified reachable.
   - M1-specific approval gate satisfied (Section 14.5 — does **not** block on hosting or OTP decisions).

---

## 14. Final Implementation Readiness Review

### 14.1 Verification Classification Legend
- **VERIFIED:** Existing behavior or prerequisite directly confirmed by evidence or successful testing.
- **DESIGN REVIEWED:** Proposed architecture has been reviewed but not implemented.
- **UNVERIFIED:** Requires additional testing, external access, credentials, or execution.
- **CLIENT DECISION:** Requires explicit client approval.
- **BLOCKED:** Cannot proceed until a named dependency is resolved.

### 14.2 Complete RBAC Permission Matrices (`fashion_ecommerce`, Read-Only `VERIFIED`)
- **Database & Users (`VERIFIED`):** `fashion_ecommerce` (`10.4.32-MariaDB`) has `8` roles (`7` staff + `customer`), `23` permissions, and `1` user (`admin@wearday.com`, `active`, `super_admin`). `payments.manage`, `dashboard.view`, and `logs.view` do **not** exist in `permissions`.

#### Matrix A — Existing RBAC (`VERIFIED` from `fashion_ecommerce` DB)

| Role | Exact Assigned Permission Slugs (`23` total in DB) |
|---|---|
| **`super_admin`** (`23`) | `admin_users.manage`, `cms.manage`, `coupons.manage`, `customers.manage`, `customers.view`, `inventory.adjust`, `inventory.view`, `orders.cancel`, `orders.update_status`, `orders.view`, `payments.view`, `products.create`, `products.delete`, `products.edit`, `products.view`, `refunds.process`, `refunds.retry`, `returns.approve`, `returns.inspect`, `returns.view`, `reviews.moderate`, `settings.manage`, `shipping.manage` |
| **`admin`** (`23`) | Same `23` permissions as `super_admin` |
| **`store_manager`** (`17`) | `coupons.manage`, `customers.manage`, `customers.view`, `inventory.adjust`, `inventory.view`, `orders.cancel`, `orders.update_status`, `orders.view`, `products.create`, `products.delete`, `products.edit`, `products.view`, `returns.approve`, `returns.inspect`, `returns.view`, `reviews.moderate`, `shipping.manage` |
| **`product_manager`** (`5`) | `products.create`, `products.delete`, `products.edit`, `products.view`, `reviews.moderate` |
| **`order_manager`** (`4`) | `orders.cancel`, `orders.update_status`, `orders.view`, `shipping.manage` |
| **`customer_support`** (`9`) | `customers.manage`, `customers.view`, `orders.cancel`, `orders.update_status`, `orders.view`, `returns.approve`, `returns.inspect`, `returns.view`, `reviews.moderate` |
| **`inventory_manager`** (`6`) | `inventory.adjust`, `inventory.view`, `products.create`, `products.delete`, `products.edit`, `products.view` |

#### Matrix B — Proposed RBAC Across All 13 Unprotected Controllers (`DESIGN REVIEWED`)
*(All 13 unprotected controllers in `routes/web.php` accounted for; `PaymentController`, `RefundController`, `OrderController`, `ReviewController`, `AdminUserController` already have route/controller checks, with `payments.manage` added to `permissions`.)*

| # | Controller | View | Create | Edit / Manage | Delete | Extra Sensitive Actions | Target Roles |
|---|---|---|---|---|---|---|---|
| 1 | `DashboardController` | `admin.staff` (basic landing) | — | — | — | Financial KPIs (`$totalRevenue`, `$todayRevenue`, `$monthlyRevenue`) gated by `payments.view` | Basic: all 7 staff; KPIs: `super_admin`, `admin` |
| 2 | `ProductController` | `products.view` | `products.create` | `products.edit` (`toggle`, images) | `products.delete` | — | `super_admin`, `admin`, `store_manager`, `product_manager`, `inventory_manager` |
| 3 | `CategoryController` | `products.view` | `products.create` | `products.edit` (sliders) | `products.delete` | `toggleGlobalSlider` (`products.edit`) | `super_admin`, `admin`, `store_manager`, `product_manager`, `inventory_manager` |
| 4 | `BrandController` | `products.view` | `products.create` | — | `products.delete` | — | `super_admin`, `admin`, `store_manager`, `product_manager`, `inventory_manager` |
| 5 | `InventoryController` | `inventory.view` | — | `inventory.adjust` | — | — | `super_admin`, `admin`, `store_manager`, `inventory_manager` |
| 6 | `ShippingController` | `shipping.manage` | — | `shipping.manage` | — | — | `super_admin`, `admin`, `store_manager`, `order_manager` |
| 7 | `ReturnController` | `returns.view` | — | `returns.approve`, `returns.inspect` | — | `refund` (`refunds.process` + `returns.approve`) | `super_admin`, `admin`, `store_manager`, `customer_support` |
| 8 | `CustomerController` | `customers.view` | — | `customers.manage` (`toggle`) | `customers.manage` | — | `super_admin`, `admin`, `store_manager`, `customer_support` |
| 9 | `CouponController` | `coupons.manage` | `coupons.manage` | `coupons.manage` | `coupons.manage` | — | `super_admin`, `admin`, `store_manager` |
| 10 | `CmsController` | `cms.manage` | `cms.manage` | `cms.manage` | `cms.manage` | `mediaLibrary` / `deleteMedia` (`cms.manage`) | `super_admin`, `admin` |
| 11 | `SettingController` | `settings.manage` | — | `settings.manage` | — | — | `super_admin`, `admin` |
| 12 | `ActivityLogController` | `logs.view` *(new)* | — | — | — | — | `super_admin`, `admin` |
| 13 | `EmailLogController` | `logs.view` *(new)* | — | — | — | — | `super_admin`, `admin` |

*(Plus `payments.manage` *(new)* seeded for `super_admin` & `admin` via `firstOrCreate` + `syncWithoutDetaching()` so `PaymentController::authorizePaymentAction()` aligns with DB permissions without overwriting custom role edits. Positive + negative `403` tests required for every role in `AdminPermissionSecurityTest`.)*

### 14.3 Refund Dispatch Ownership & Reconciliation Concurrency (`DESIGN REVIEWED` + `UNVERIFIED` Live PSP)
- **Current PSP Behavior (`VERIFIED`):** `StripeGateway::processRefund()` sends `Idempotency-Key` (`POST /v1/refunds`); `PayPalGateway::processRefund()` sends `PayPal-Request-Id` (`POST /v2/payments/captures/{id}/refund`). Neither implements `lookupRefund()`, and neither provider guarantees idempotency indefinitely (`UNVERIFIED` live; Stripe's documented window is 24h, PayPal's is time-bounded — **external dependency**).
- **Explicit Refund Attempt States:** `requested` (persisted, not dispatched) -> `dispatched` (claimed and request may have reached provider) -> `unknown` (outcome cannot be established) -> `succeeded` (provider confirmed) | `failed` (provider failure definitively confirmed).
- **A. Atomic Initial Dispatch Ownership (`refund_attempts` columns: `dispatch_token`, `dispatch_started_at`, `dispatch_lease_until` — separate from reconciliation):**
  1. **TX1 (Persist Intent):** Lock `payment` (`lockForUpdate()`), validate refundable balance, insert `refund_attempts` with `status = 'requested'` and stable `idempotency_key`, and commit TX1.
  2. **Atomic Dispatch Claim:** Before sending HTTP, worker generates UUID `$dispatchToken` and executes a single atomic `UPDATE refund_attempts SET status = 'dispatched', dispatch_token = ?, dispatch_started_at = NOW(), dispatch_lease_until = DATE_ADD(NOW(), INTERVAL 60 SECOND) WHERE id = ? AND status = 'requested' AND (dispatch_lease_until IS NULL OR dispatch_lease_until < NOW()) LIMIT 1`. Only if `affectedRows === 1` does the worker proceed; concurrent workers see `affectedRows === 0` and abort/skip.
  3. **Lock-Free HTTP Dispatch:** Worker calls `$gateway->processRefund(...)` **outside** any DB transaction or row lock.
  4. **Ownership Verification Before Saving:** Worker saves `succeeded` / `failed` / `unknown` using `UPDATE refund_attempts SET status = ?, ... WHERE id = ? AND dispatch_token = ?` inside a short transaction (updating `payments.status` only on `succeeded`).
  5. **Crash Recovery:** If a worker crashes *after* `status = 'dispatched'` was committed (provider may have received the request), the row stays `dispatched` (never reverted to `requested` and **never blindly resent**). Once `dispatch_lease_until` expires, `ecommerce:reconcile-refunds` claims it via the reconciliation mechanism below.
- **B. Atomic Reconciliation Claim Mechanism (`refund_attempts` columns: `reconciliation_token`, `reconciliation_started_at`, `reconciliation_lease_until`):**
  1. **Atomic Claim:** Worker generates UUID `$reconToken` and executes `UPDATE refund_attempts SET reconciliation_token = ?, reconciliation_started_at = NOW(), reconciliation_lease_until = DATE_ADD(NOW(), INTERVAL 120 SECOND) WHERE id = ? AND ((status = 'dispatched' AND (dispatch_lease_until IS NULL OR dispatch_lease_until < NOW())) OR status = 'unknown') AND (reconciliation_lease_until IS NULL OR reconciliation_lease_until < NOW()) LIMIT 1`. Only if `affectedRows === 1` does the worker proceed.
  2. **Skip Active Lease & Expired Lease Recovery:** Concurrent workers see `affectedRows === 0` and skip; crashed workers' 120s leases expire automatically for the next run to reclaim.
  3. **Lock-Free Provider Lookup & Ownership Verification:** Worker calls `lookupRefund()` **without holding any DB row lock** and persists the outcome using `WHERE id = ? AND reconciliation_token = ?`.
  4. **Retry & Manual Review Rules:** Stale `dispatched` and `unknown` attempts are **never** automatically resent or blindly retried. If provider lookup is unavailable, mark `requires_manual_review = true` for Admin `"Reconcile Status"` UI. Retry is permitted **only** when `status === 'failed'` is definitively confirmed.
- **Failure Scenarios A–E:**
  - **A (Crash after `requested`, before dispatch claim):** Safe to claim via `dispatch_token` and dispatch using the persisted `idempotency_key`.
  - **B (PSP succeeds, crash after `dispatched` before saving response):** Remains `dispatched`; after 60s `dispatch_lease_until` expires, `ecommerce:reconcile-refunds` claims via `reconciliation_token`, queries PSP, sets `succeeded` (blocking any second refund).
  - **C (Network timeout):** Sets `unknown`; blocks retries until reconciliation resolves `unknown`.
  - **D (Concurrent dispatch or reconciliation):** Prevented by atomic `dispatch_token` and `reconciliation_token` leases.
  - **E (Admin retries `unknown`):** Blocked (`422`); Admin must reconcile first.

### 14.4 Safe 12-Step Migration Execution Gate (`DESIGN REVIEWED`)
For `2026_12_05_100000_upgrade_multi_provider_payment_architecture` (`VERIFIED`: alters `orders.payment_status` & `payments.status` ENUMs, adds columns, creates 3 tables; `down()` drops them):
1. Static review of `up()` and `down()`.
2. Create a disposable database clone (`fashion_ecommerce_clone` via `mysqldump`).
3. Run migration on `fashion_ecommerce_clone`.
4. Verify resulting schema and data on clone.
5. Run `migrate:rollback` on `fashion_ecommerce_clone` *(never test rollback on `fashion_ecommerce` or production)*.
6. Verify rollback results on clone.
7. Run migration again on `fashion_ecommerce_clone`.
8. Verify final schema on clone.
9. Verify `fashion_ecommerce_test` compatibility (`php artisan test`).
10. Back up `fashion_ecommerce` (and production) via timestamped `mysqldump`.
11. Obtain explicit migration approval.
12. Only then apply the migration to `fashion_ecommerce`.
*(Steps 1–9 are mandatory prerequisites to Step 12. None of these are executed during Phase 3A.3.)*

### 14.5 Milestone-Specific Approval Gates
- **M1 (Security & Financial Integrity):** *Requires:* Approval of RBAC matrix (Section 14.2), Refund crash-recovery design (Section 14.3), Demo removal scope, and DB backup + `fashion_ecommerce_test` readiness. *(Does NOT block on hosting or OTP policy.)*
- **M2 (Infrastructure):** *Requires:* Client decisions on hosting model (Node.js + PHP/Laravel), queue/cron support, Reverb vs. Pusher, SMTP credentials, and domain/SSL.
- **M3 (Six Confirmed Features):** *Requires:* Client decisions on OTP enforcement policy, Bank Transfer hold duration/currencies/proof rules, notification retention, and return image retention.
- **M4 (Commerce & Payment Integration):** *Requires:* Stripe & PayPal sandbox credentials and webhook endpoints.
- **M5 (Production Readiness):** *Requires:* Final Chrome E2E acceptance, production `.env`, deployment/rollback plan, and client sign-off.

### 14.6 Reassessed Effort Estimates (Separated, Non-Binding)

| Work Category | M1 | M2 | M3 | M4 | M5 | Total |
|---|---|---|---|---|---|---|
| **1. Engineering Implementation** | 14–18h | 4–6h | 35–47h | 10–14h | 9–12h | **72–97h** |
| **2. Automated Testing** | 8–12h | 2–3h | 10–13h | 6–8h | 6–8h | **32–44h** |
| **3. Manual QA (incl. Chrome E2E)** | 1–2h | 1h | 3–4h | 2–3h | 6–8h | **13–18h** |
| **4. Infrastructure & Deployment** | — | 8–11h | 2–3h | 2h | 2h | **14–18h** |
| **5. Contingency (Unknowns)** | 2–3h | 2h | 5–7h | 2–3h | 2–3h | **13–18h** |
| **Total Planning Range** | **25–35h** | **17–23h** | **55–74h** | **22–30h** | **25–33h** | **144–195h** |

*Basis of adjustment (+20–29h vs. 3A.1):* Separated Manual QA (`13–18h`) and Contingency (`13–18h`) explicitly, and added `+1h` to Return Photo Uploads for private-disk authorized delivery routes. External/client dependencies (credentials, hosting procurement, legal/policy decisions) are excluded from developer hours.

### 14.7 Final Milestone Readiness Table

| Milestone | Existing Status | Design Readiness | Execution Prerequisites | Client Approval | External Deps | Implementation Allowed |
|---|---|---|---|---|---|---|
| **M1 — Security & Financial Integrity** | Gaps `VERIFIED` | **`DESIGN REVIEWED`** | `fashion_ecommerce_test` ready (`VERIFIED`); `mysqldump` backup (`Pending`) | **`CLIENT DECISION`** (M1 checklist) | None | **No** (awaiting M1 approval) |
| **M2 — Infrastructure Foundations** | Gaps `VERIFIED` | **`DESIGN REVIEWED`** | Disposable clone migration gate (`Steps 1–9` `Pending`) | **`CLIENT DECISION`** (hosting/SMTP/Reverb) | VPS, SMTP, Domain/SSL | **No** |
| **M3 — Six Confirmed Features** | Missing/Mocked `VERIFIED` | **`DESIGN REVIEWED`** | M1 + M2 (`SMTP`, `Reverb`) | **`CLIENT DECISION`** (OTP/Bank/retention policies) | SMTP (M2), Reverb/Pusher (M2) | **No** |
| **M4 — Commerce & Payment Integration** | Sandbox **`UNVERIFIED`** | **`DESIGN REVIEWED`** | M1 + M2 | **`CLIENT DECISION`** (PSP sandbox gate) | Stripe & PayPal sandbox keys | **No** |
| **M5 — Production Build & Final QA** | **`BLOCKED`** (`next build` & lint fail; 24 tests deleted) | **`DESIGN REVIEWED`** | M1–M4 + Chrome staging | **`CLIENT DECISION`** (final sign-off) | Staging environment | **No** |

### 14.8 M1 — Explicit Implementation Approval Checklist

| Checklist Item | Status | Notes / Evidence |
|---|---|---|
| RBAC existing (`Matrix A`) and proposed (`Matrix B`) reviewed | **Pending** | Matrices documented in Section 14.2 (`VERIFIED` DB state) |
| Thirteen-controller permission coverage confirmed | **Confirmed** | All 13 unprotected controllers mapped in Matrix B |
| Super-admin access preservation verified | **Confirmed** | `super_admin` retains all 23 + 2 new permissions via `syncWithoutDetaching()` |
| Refund state lifecycle approved (`requested`/`dispatched`/`unknown`/`succeeded`/`failed`) | **Pending** | Defined in Section 14.3; awaits M1 sign-off |
| Refund reconciliation concurrency design approved (`reconciliation_token` + 120s lease) | **Pending** | Defined in Section 14.3; awaits M1 sign-off |
| Provider-specific idempotency limitations documented | **Confirmed** | Stripe `Idempotency-Key` (24h) & PayPal `PayPal-Request-Id` documented; `lookupRefund()` missing |
| Demo/simulator removal scope approved | **Pending** | `<RealtimeSimulator />`, login prefill, `"Simulated Token"`, `+14.2%` badge |
| `fashion_ecommerce_test` connectivity verified | **Confirmed** | `20/20` tests (`133` assertions) passed against `fashion_ecommerce_test` in Phase 2 |
| Database backup readiness confirmed | **Pending** | Timestamped `mysqldump` of `fashion_ecommerce` required immediately before M1/M2 changes |
| Existing 472 uncommitted changes protected | **Confirmed** | Preserved untouched (`git status` verified) |
| No conflicting Git or migration operations planned | **Confirmed** | M1 performs no Git commits and follows Section 14.4 Migration Gate |

---

## 10. External Access & Credentials Required
1. **Stripe** sandbox & live keys (`publishable_key`, `secret_key`, `webhook_secret`).
2. **PayPal** sandbox & live credentials (`client_id`, `client_secret`, `webhook_id`).
3. **SMTP** credentials (host, port, username, password, verified sender domain).
4. **Hosting / VPS** access supporting PHP 8.2, MySQL/MariaDB, Node.js (`next start`), Reverb WebSocket port/proxy, Supervisor (`queue:work`), and Cron (`schedule:run`).
5. **Production Domain(s)** (storefront URL + API/admin URL) & SSL certificates.

---

## 11. Remaining Client Decisions
1. **Production Hosting Model:** Confirm Node.js + PHP/Laravel hosting (required for current SSR + `/api/revalidate` + Reverb).
2. **Email Activation Enforcement:** Confirm whether new registrations are blocked from checkout/login until OTP verification, or allowed to browse/checkout while unverified.
3. **Unverified Features (Still Excluded from Scope):** Confirm deferral/removal of **SMS 2FA (`/account/security`)**, **Outfit Builder (`OutfitBuilder`)**, and **AI-Agent Support**.
4. **Bank Transfer Currencies & Expiry:** Confirm how many hours/days an unpaid Bank Transfer order holds reserved inventory before auto-cancellation (default is 60 min in `ecommerce:cancel-expired-orders`, which is too short for manual bank wires).

---

## 12. Recommended Execution Order (Milestone-Specific Gates)
1. **M1 Gate -> Execute M1:** Obtain M1-only approvals (RBAC matrices, refund lifecycle & reconciliation concurrency, demo-removal scope), take `mysqldump` backup, verify `fashion_ecommerce_test` readiness, and execute **M1** (including M1 inline tests). *(M1 does NOT wait on M2–M4 decisions or PSP credentials.)*
2. **M2 Gate -> Execute M2:** Obtain hosting model, SMTP credentials, queue/cron support, Reverb vs. Pusher decision, domain & SSL, and execute **M2** (including the 12-step Migration Execution Gate).
3. **M3 Gate -> Execute M3:** Obtain OTP enforcement, Bank Transfer currencies/expiry, notification retention, and return-image retention policies, and execute **M3** (including all 6 feature test suites).
4. **M4 Gate -> Execute M4:** Obtain Stripe & PayPal sandbox credentials + webhook configuration, and execute **M4** (`PaymentSystemTest`, Wishlist, Order Confirmation).
5. **M5 Gate -> Execute M5:** Provision staging environment, execute **M5** (`next build`, ESLint, remaining regression suite, CI workflow, Chrome E2E), obtain final client sign-off, and deploy.
