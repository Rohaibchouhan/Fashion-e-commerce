# WearDay Completion Checklist

**Repository:** `G:\Fashion e-commerce`  
**Created:** 2026-12-08  
**Updated:** 2026-12-08  
**Status Legend:** `Not Started` | `In Progress` | `Blocked` | `Verified`  

---

## Phase 0 — Protect and Prepare the Project

| Task | Description | Status | Evidence / Notes |
|---|---|---|---|
| 0.1 | Git state and working tree protection | Verified | Branch `master`, HEAD `3816b7f` (`12/8/2026`); 0 staged, 84 unstaged modified, 5 unstaged deleted, 20 initial untracked items preserved untouched. |
| 0.2 | Review audit findings against current working tree | Verified | Confirmed findings in `ReturnService.php:332` vs `2026_11_14_170012` enum, `OrderResource.php:77`, `CheckoutService.php:404-415`, `cart.service.ts:88-104`, `outfits.ts:21-69`, `BrandController.php`, `CmsController.php`, `services.php:53`, `order-tracking/page.tsx:15`, missing Admin HTTP Feature tests, and unconfigured Firebase/Stripe/PayPal env vars. |
| 0.3 | Create tracked completion checklist | Verified | Created `docs/project-recovery/WEARDAY_COMPLETION_CHECKLIST.md` without modifying `docs/project-audit/COMPLETE_REMAINING_WORK_AUDIT.md`. |
| 0.4 | Verify development tools and dependencies | Verified | PHP `8.2.12`, Composer `2.9.3`, Laravel `12.72.0`, Node `v24.16.0`, npm `11.13.0`, Next.js `16.4.6`, React `19.3.0`, TypeScript `5.9.3`; `vendor/` and `node_modules/` present; required PHP extensions loaded. |
| 0.5 | Inspect database configuration without modifying data | Verified | `.env` sets `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=fashion_ecommerce`. `phpunit.xml` sets `DB_CONNECTION=mysql`, `DB_DATABASE=fashion_ecommerce_test`. `tests/TestCase.php` blocks SQLite, MariaDB, MySQL `< 8.0`, and non-`fashion_ecommerce_test` DBs. |
| 0.6 | Identify and verify MySQL 8+ installation | Blocked | No MySQL/MariaDB Windows service is registered or listening on `127.0.0.1:3306`. The only installed server binary (`C:\xampp\mysql\bin\mysqld.exe`) is `10.4.32-MariaDB`, which does not meet the MySQL 8.0+ requirement. |
| 0.7 | Prepare the isolated test database (`fashion_ecommerce_test`) | Blocked | Stopped per Task 0.7 safety rule because Task 0.6 is Blocked (genuine MySQL 8.0+ server is unavailable). |
| 0.8a | Test configuration and safety guard verification | Verified | `phpunit.xml` and `tests/TestCase.php:28-89` enforce MySQL 8.0+ and `fashion_ecommerce_test`; `tests/Feature/DatabaseSafetyGuardTest.php` passed (`4 passed, 8 assertions`). |
| 0.8b | Live database metadata connection and isolation verification | Blocked | MySQL 8+ unavailable (`127.0.0.1:3306` refused connection; only `10.4.32-MariaDB` binary installed). Cannot claim live database isolation verification until genuine MySQL 8.0+ is running. |

---

## Phase 1 — Critical Refund and Payment Defects

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 1.1 | Fix `refunds.status` enum mismatch (`manual_required`, `processing`) via migration | Not Started | `app/Services/ReturnService.php:303,332` vs `database/migrations/2026_11_14_170012_create_returns_and_refunds_tables.php:88`. Requires MySQL 8.0+ for migration test. |
| 1.2 | Remove hardcoded `'8821'` `paymentLast4` fallback in `OrderResource.php:77` | Not Started | Ensure `null` or actual masked last-4 is returned. |
| 1.3 | Remove hardcoded `TEST_PAYMENT_WEBHOOK_SECRET` fallback in `config/services.php:53` | Not Started | Require explicit env config for non-empty secret. |
| 1.4 | Audit/remove unused legacy `BankTransferGateway.php` and `CardGateway.php` stubs | Not Started | Confirm no remaining references before cleanup. |
| 1.5 | Verify payment provider config & sandbox test-payment flow | Not Started | Configure Stripe/PayPal/Test Payment env keys without live charges. |

---

## Phase 2 — Checkout Correctness

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 2.1 | Enforce `ShippingZone::matchesAddress()` in `CheckoutService::processCheckout()` | Not Started | `app/Services/CheckoutService.php:404-415` omits zone validation present in `calculateQuote()`. |
| 2.2 | Fix checkout coupon hydration edge case in `resources/js/app/checkout/page.tsx:174-176` | Not Started | Sync late-hydrated `useCartStore` coupon state cleanly. |
| 2.3 | Verify checkout totals, tax, discount, and shipping parity between frontend quote and backend order | Not Started | Depends on MySQL 8.0+ test DB. |
| 2.4 | Verify idempotency, stock reservation, and cart clearing only after verified payment | Not Started | Depends on MySQL 8.0+ test DB. |

---

## Phase 3 — Homepage and Product Browsing

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 3.1 | Replace hardcoded `OutfitBuilder` product IDs (`6, 3, 7, 8`) in `resources/js/constants/outfits.ts` | Not Started | Back with real CMS/Product API data or remove static bundle IDs. |
| 3.2 | Review `/categories` initial hardcoded `CATEGORIES` fallback & `/men` `/women` error banners | Not Started | `resources/js/app/categories/page.tsx`, `men/page.tsx`, `women/page.tsx`. |
| 3.3 | Verify catalog filtering, sorting, search, variants, and related products against live API | Not Started | Depends on running Laravel/Next.js + MySQL 8.0+. |

---

## Phase 4 — Customer Account and Authentication

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 4.1 | Validate `avatar` in `CustomerProfileRequest` or align `AuthService::updateProfile()` | Not Started | `app/Services/AuthService.php:153-155`. |
| 4.2 | Verify registration, 6-digit email activation OTP, login, logout, and password reset | Not Started | Depends on MySQL 8.0+ & mail/queue verification. |
| 4.3 | Verify profile editing, address CRUD, default address handling, and deletion request flow | Not Started | Depends on MySQL 8.0+ test DB. |

---

## Phase 5 — Wishlist, Cart and Order Management

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 5.1 | Remove static `VALID_COUPONS` offline fallback on 5xx/network error in `cart.service.ts:88-104` | Not Started | Surface explicit API error instead of fake coupon validation. |
| 5.2 | Remove default `"WD-88219"` input prefill in `resources/js/app/order-tracking/page.tsx:15` | Not Started | Start with empty input placeholder. |
| 5.3 | Verify wishlist API sync, stock-checked move-to-cart, order history, tracking, and cancellation | Not Started | Depends on MySQL 8.0+ test DB. |

---

## Phase 6 — Returns and Refunds

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 6.1 | Verify return request creation, private photo upload (`local` disk), and authorized image streaming | Not Started | Depends on MySQL 8.0+ test DB. |
| 6.2 | Verify admin return approval, inspection, and refund execution (with & without payment record) | Not Started | Blocked on Task 1.1 (`refunds.status` enum fix) and MySQL 8.0+. |

---

## Phase 7 — Admin CRUD and Content Management

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 7.1 | Add old/orphaned file cleanup on Brand logo update/delete in `BrandController.php` | Not Started | Delete replaced/removed files from `public` disk. |
| 7.2 | Add old/orphaned file cleanup on CMS banner update/delete in `CmsController.php` | Not Started | Delete replaced/removed banner images from `public` disk. |
| 7.3 | Verify Admin Products, Categories, Brands, Coupons, Shipping, and CMS CRUD end-to-end | Not Started | Depends on MySQL 8.0+ test DB. |

---

## Phase 8 — Admin Business Operations

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 8.1 | Align admin sidebar navigation visibility with user permissions in `admin/layouts/app.blade.php` | Not Started | Backend enforces `403`; sidebar currently hides only Reports and Roles. |
| 8.2 | Verify Inventory adjustments/low-stock filtering, Order status transitions, and Payment/COD review | Not Started | Depends on MySQL 8.0+ test DB. |
| 8.3 | Verify Contact replies, Newsletter management, Settings, Roles/Permissions, and Reports/CSV export | Not Started | Depends on MySQL 8.0+ test DB. |

---

## Phase 9 — Email, Notifications and Background Jobs

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 9.1 | Configure Firebase/FCM environment keys (`FCM_ENABLED`, `FIREBASE_*`, `NEXT_PUBLIC_FIREBASE_*`) | Not Started | External credentials required. |
| 9.2 | Verify queued mailables (`HardenedQueuedMailable`), retry/backoff, and `ContactReplyMail` failure tracking | Not Started | Depends on MySQL 8.0+ & queue worker/scheduler test. |
| 9.3 | Verify `PushOutbox` processing, audience isolation (`admin` vs `customer`), and shared-hosting cron | Not Started | Depends on MySQL 8.0+ & FCM config. |

---

## Phase 10 — Frontend Reliability and API Integration

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 10.1 | Replace obsolete `192.168.100.106` URLs in `.env` and `.env.local` with target local/staging URLs | Not Started | Update `APP_URL`, `FRONTEND_URL`, `NEXT_PUBLIC_API_BASE_URL`. |
| 10.2 | Verify `npm run lint`, `npx tsc --noEmit`, and offline-safe `npm run build` | Not Started | Lint & TSC passed in audit; `next build` deferred until code fixes complete. |
| 10.3 | Verify CMS-backed vs static policy pages (`/policies/*`) and `/api/revalidate` webhook | Not Started | |

---

## Phase 11 — Test Restoration and Regression

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 11.1 | Run full PHPUnit Unit and Feature test suites against MySQL 8.0+ (`fashion_ecommerce_test`) | Not Started | Blocked until genuine MySQL 8.0+ and `fashion_ecommerce_test` exist. |
| 11.2 | Add missing Admin HTTP Feature tests (Auth, Reports, Settings, Roles, Contact Reply, Reviews, CMS) | Not Started | Depends on 11.1. |

---

## Phase 12 — Real Browser End-to-End QA

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 12.1 | Execute full Customer E2E journey in running Next.js + Laravel browser session | Not Started | Blocked until MySQL 8.0+, servers, and Phases 1–10 are ready. |
| 12.2 | Execute full Admin Dashboard E2E journey in browser | Not Started | Blocked until MySQL 8.0+, servers, and Phases 1–10 are ready. |

---

## Phase 13 — Deployment Readiness

| Task | Description | Status | Blocker / Notes |
|---|---|---|---|
| 13.1 | Verify `deploy/` scripts, Supervisor/cron scheduler, storage symlink, and production env checklist | Not Started | |
| 13.2 | Final production-readiness sign-off | Not Started | Depends on Phases 0–12. |
