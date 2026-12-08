# WearDay Fashion E-Commerce — Complete Remaining Work Audit

**Date:** 2026-12-07  
**Repository:** `G:\Fashion e-commerce`  
**Stack:** Laravel 12 (PHP 8.2.12), Next.js 16.4.6 / React 19.3.0, Blade Admin Portal, MySQL-required target  
**Audit Scope:** Strict read-only codebase inspection (no application code, migrations, `.env`, or database records modified).

---

## 1. Executive Summary

WearDay has a **substantially built core commerce and admin codebase**, including full product/order/refund/CMS/review/payment-gateway backends and a Next.js 16 storefront. However, the project is **not yet complete or production-ready** for internal/local full-stack operation without connecting external third-party services:

- **Database Engine Blocker (`CRITICAL`):** Local XAMPP runs `10.4.32-MariaDB` (`mariadb.org binary distribution`) while the project requires MySQL. Both M3.5 migrations (`2026_12_07_000005` and `2026_12_07_000006`) were rolled back and are `Pending`; database-writing feature tests (`12` Feature test files) are blocked until a real MySQL server is used (or the restriction is waived).
- **Broken / No-Op Storefront Features:** Return photo upload is a client-only filename stub; Wishlist is hardcoded to `["prod-1", "prod-4", "prod-9"]` in `localStorage` instead of `/api/v1/wishlist`; Security 2FA is a fake local state toggle and account deletion has no UI; Address edit and Order cancel UIs are missing despite existing backend endpoints; Checkout clears the cart *before* external gateway redirect; Order Confirmation hardcodes `"Payment Pending"`.
- **Incomplete Admin CRUD & Missing Modules:** Categories, Brands, Coupons, CMS Banners, and Shipping Methods lack `edit`/`update` (and/or `create`/`delete`); Settings lacks validation; Tax Management is only a single flat percentage; Reports & Analytics and Role/Permission CRUD do not exist; Newsletter never emails/returns the unsubscribe token.
- **Security & Correctness Bugs:** Blog detail page renders raw HTML without `sanitizeHtml()` (XSS risk); `InventoryController::index()` has an ungrouped `orWhereHas` that bypasses `low_stock=1` when searching; `ReturnService::approveReturn()` generates dummy `shipping.wearday.com` URLs; `next build` fails offline during `/new-arrivals` static prerendering; `npm run lint` reports `122` errors and `99` warnings.

---

## 2. Complete Module Inventory

Status definitions: `COMPLETED` | `PARTIAL` | `MISSING` | `BROKEN` | `BLOCKED` | `UNVERIFIED`

### Storefront (Next.js 16)
| Module | Status | Summary |
| :--- | :--- | :--- |
| Homepage | `PARTIAL` | Renders API-backed sections, but `HomepageSection` / `TrustBadge` have no admin CRUD and `next build` fails offline. |
| Product Listing (`/shop`) | `PARTIAL` | Implemented with API pagination/filters; offline `next build` fails on `/new-arrivals` prerender. |
| Product Details (`/products/[slug]`) | `PARTIAL` | Variant selection & reviews work; color swatches lack `aria-label`/`aria-pressed`; lacks `generateMetadata`. |
| Product Search (`/search`) | `COMPLETED` | Implemented against `/api/v1/products`. |
| Filtering and Sorting | `COMPLETED` | Implemented in `ProductFilters` / `/shop`. |
| Categories (`/categories`) | `PARTIAL` | Works against API; lacks page-level SEO metadata. |
| Product Variants | `COMPLETED` | Size/color variant selection and stock checks implemented. |
| Product Reviews | `COMPLETED` | Submission (`reviews.submit` rate limiter) and listing implemented. |
| Wishlist | `PARTIAL` *(M3.1 + M3.2 Code Complete — DB Test Blocked)* | API-backed wishlist (`M3.1`) + variant-aware Move to Bag with backend stock validation & cart rollback (`M3.2`); `WishlistApiTest` blocked on MariaDB. |
| Shopping Cart | `PARTIAL` | Cart CRUD works; checkout now inherits `coupon` from `useCartStore` and preserves cart on redirect (`M1.3`). Live gateway E2E pending. |
| Checkout | `PARTIAL` | Coupon persistence, isolated inline login `<form>`, `sessionStorage` idempotency key, and post-verification cart clearing fixed (`M1.3`). Live gateway E2E pending. |
| Order Confirmation | `PARTIAL` *(Code Complete — DB Migration Pending)* | Dynamic payment status (`M2.1`) + secure hashed guest confirmation token (`M2.2`) implemented; pending MySQL migration & live E2E verification. |
| Customer Account & Orders | `IMPLEMENTED` *(M2.3 & M5.3 Complete)* | Order list/detail/bank-proof upload, tracking non-linear statuses (`M2.3`), detail error classification (`M2.3`), and customer Cancel Order UI (`M5.3` with `canCancel` capability, confirmation modal, & `POST /orders/{orderNumber}/cancel`) work. |
| Profile Management | `IMPLEMENTED` *(M5.1 Complete)* | Hydrates authenticated user from `GET /auth/me` via `useAuthStore.refreshUser()`, syncs form fields, removes `"Alex Morgan"` / `"AM"` / sample phone defaults, and fixes `AuthService::updateProfile()` email/phone clearing. |
| Address Management | `IMPLEMENTED` *(M5.2 Complete)* | Add, edit (`PUT /auth/addresses/{id}`), delete, and default-shipping/billing toggling implemented without `"Alex"`/`"Morgan"` hardcoded defaults; `AuthService.normalizeAddress()` keeps store and checkout synced. |
| Security Settings (`/account/security`) | `BROKEN` | 2FA toggle is fake client-only `useState(false)`; missing UI for `POST /auth/delete-account-request`. |
| Return Request & Photo Upload | `BROKEN` | `returns/new/page.tsx` only stores filename string; never uploads `File` objects; `ReturnController` only accepts URL arrays. |
| Blog & CMS Pages | `COMPLETED` | CMS pages and `blog/[slug]/page.tsx:96` sanitize HTML via hardened `sanitizeHtml()`. |
| SEO (`sitemap`, `robots`, `metadata`) | `MISSING` | No `sitemap.ts` or `robots.ts`; most routes lack `metadata`/`generateMetadata`, `openGraph`, and `metadataBase`. |

### Ecommerce Operations (Laravel Backend)
| Module | Status | Summary |
| :--- | :--- | :--- |
| Product Management | `COMPLETED` | Full CRUD, variants, atomic inventory init, image upload/reorder (`ProductController`, `ProductService`). |
| Inventory & Stock Tracking | `COMPLETED` | Atomic reservations/restoration work; `InventoryController::buildIndexQuery()` now groups search conditions under `low_stock=1` (verified via `InventoryQueryFilterTest`). |
| Category Management | `IMPLEMENTED` *(M7.1 Complete — DB Tests Pending MySQL 8.0+)* | `edit`/`update` routes & UI (`admin.categories.edit`, `admin.categories.update`), unique slug validation/auto-suffixing (`resolveUniqueSlug`), circular hierarchy prevention (`wouldCreateCycle`), and product/child-safe `destroy()` implemented. |
| Brand Management | `IMPLEMENTED` *(M7.2 Complete — DB Tests Pending MySQL 8.0+)* | `edit`/`update` routes & UI (`admin.brands.edit`, `admin.brands.update`), unique slug validation (`resolveUniqueSlug`), `public` disk logo upload/preservation/removal, status toggle, and product-safe `destroy()` implemented. |
| Order & Status Management | `COMPLETED` | State-machine transitions, cancellation + stock restoration, status history (`OrderController`, `OrderService`). |
| Shipping Management | `IMPLEMENTED` *(M7.5 & M7.6 CRUD Complete — Shipment Tracking & DB Tests Pending)* | Full `ShippingMethod` (`M7.5`) & `ShippingZone` (`M7.6`) CRUD, deterministic `ShippingZone::matchesAddress()` / `specificityScore()` precedence (Country+State > Country > Global), `GET /api/v1/shipping/methods` region filtering, and checkout enforcement implemented; standalone `Shipment` tracking updates & MySQL 8.0+ DB tests pending. |
| Return & Refund Management | `IMPLEMENTED` *(M4.1–M4.4 Complete — DB Tests Pending MySQL 8.0+)* | Multipart return photo upload (`M4.1`), frontend `FormData` upload & protected preview (`M4.2`), admin photo review + dummy shipping URL/tracking removal (`M4.3`), and null-payment refund handling + return status consistency (`M4.4`) implemented; MySQL 8.0+ DB integration tests pending. |
| Coupon & Discount Management | `IMPLEMENTED` *(M7.3 & M7.4 Complete — DB Tests Pending MySQL 8.0+)* | `edit`/`update` routes & UI, UTC `start_date`/`end_date` window validation (`M7.3`), `coupon_product`/`coupon_category` restriction syncing in `CouponController`, and eligible-line-item `CartService::applyCoupon()` enforcement (`M7.4`) implemented. |
| Tax Management | `MISSING` | Only a single flat `tax_rate_percentage` setting; no regional/country/state tax rules or tax classes. |

### Customer Communication
| Module | Status | Summary |
| :--- | :--- | :--- |
| Contact Form Backend | `COMPLETED` | Persists `ContactMessage`, queues `ContactMessageNotificationMail`, rate-limited (`ContactBackendTest`). |
| Newsletter Subscription Backend | `IMPLEMENTED` | Stores subscriber + `unsubscribe_token_hash`, queues `NewsletterSubscriptionMail` with raw unsubscribe token link + `EmailLog` (`NewsletterUnsubscribeTokenTest`). |
| Email Activation OTP | `COMPLETED` | 6-digit hashed OTP, expiry, cooldown, resend, blocking pending users (`EmailActivationOtpTest`). |
| Customer Notifications & FCM | `BLOCKED` | Code + `push_outbox` implemented; blocked on MariaDB engine restriction, pending migrations, `queue:work` cron, and deferred Firebase credentials. |
| Admin Notifications & FCM | `BLOCKED` | Code + Blade UI implemented; same DB/migration/Firebase blockers as above. |
| Order & Return Emails | `IMPLEMENTED` *(M9.2 Hardened — Hostinger Cron & Live SMTP Pending Deployment)* | All 8 Mailables & 3 listeners hardened (`$tries=3`, `$timeout=30`, backoff `[10,30,60]`, `failed()` hooks, idempotent order confirmation), plus `queue:work --stop-when-empty` scheduled in `console.php`; Hostinger cron & live SMTP verification pending deployment. |

### Admin Dashboard (Laravel Blade)
| Module | Status | Summary |
| :--- | :--- | :--- |
| Dashboard Statistics | `COMPLETED` | Real DB KPIs, pipeline counts, low stock, bestsellers, financial permission gating (`DashboardController`). |
| Customer Management | `COMPLETED` | Listing, detail, status management (`CustomerController`). |
| Product, Order, Inventory, Returns | `PARTIAL` | Products & Orders complete; Inventory has search+low_stock bug; Returns uses dummy label URLs. |
| Payments & Refunds | `COMPLETED` | Multi-provider config, test/live separation, COD collection, bank proof review, lease-based refunds. |
| Discounts (Coupons) | `PARTIAL` | Missing edit/update and date/scope fields. |
| CMS Management | `IMPLEMENTED` *(M7.7 & M7.8 Complete — DB Tests Pending MySQL 8.0+)* | Pages, Footer Links, FAQs, Blog, Banners (`M7.7`), and HomepageSection & TrustBadge CRUD (`M7.8`, icon allowlist, JSON validation, `sort_order` active scopes, & `CustomerFavoritesTrustBar` API integration) complete. |
| Settings | `PARTIAL` | `SettingController::update()` has no validation, breaks unchecked checkboxes, omits group/type metadata. |
| Roles & Permissions | `IMPLEMENTED` *(M8.5 Complete — DB Tests Pending MySQL 8.0+)* | Full `RoleController` CRUD (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`), module-grouped permission assignment, protected system roles (`UserRole`), privilege-escalation & self-modification guards, and `ActivityLog` auditing (`RoleManagementAuthorizationTest`). |
| Reports & Analytics | `IMPLEMENTED` *(M8.4 Complete — DB Tests Pending MySQL 8.0+)* | `AdminReportService`, `ReportController`, per-currency revenue/refund/discount/AOV breakdown, historical product/category snapshots, daily sales & new customers in store timezone, and formula-safe CSV export (`AdminReportServiceTest`). |

### Payment Operations (Internal / Test Flows)
| Module | Status | Summary |
| :--- | :--- | :--- |
| Test/Dev Payment Flow | `COMPLETED` | `TestGateway`, sandbox/live mode toggle, `PaymentSystemTest` (HTTP-mocked). |
| Payment Status & Records | `COMPLETED` | `Payment`, `PaymentTransaction`, `PaymentStatusHistory` state tracking. |
| Refund Management | `COMPLETED` | `RefundAttempt` atomic lease, idempotency, reconciliation (`RefundReliabilityTest`). |
| Failed Payment Handling | `COMPLETED` | `markPaymentFailedOrCancelled` + `PaymentOutcomeEvent` notification trigger. |
| Bank Transfer Workflow | `COMPLETED` | Proof upload (`local` disk, MIME/magic-byte check), admin approve/reject, stock commit/flagging (`BankTransferPaymentTest`). |

---

## 3. Completed Functionality with Verification Evidence

- **Products, Orders, Payments, Refunds, Bank Transfer, CMS Footer/Pages/Blog, Reviews, Contact, OTP:** Verified in source code across `app/Http/Controllers/Admin/*`, `app/Services/*`, `routes/api.php`, `routes/web.php`, and covered by 12 Feature test files + `FcmServiceTest.php` (`4 passed, 13 assertions` in this session).
- **TypeScript Type Safety:** `npx tsc --noEmit` passed with **0 errors** in this session.
- **FCM Outbox & Auth Isolation (Code-level):** `FcmService`, `NotificationService`, `PushToken`, `PushOutbox`, `AdminNotificationController`, and `PushTokenController` verified via `php -l` and `php artisan route:list --path=notifications`.

---

## 4. Partially Implemented Functionality

- **Categories, Brands, Coupons, CMS Banners, Shipping Methods:** Create/list/delete exist without edit/update (or without create/delete for Shipping Methods and Banners).
- **Admin Settings & Roles:** Settings lacks validation/checkbox handling; Roles/Permissions lacks role/permission CRUD.
- **Newsletter:** Missing unsubscribe token delivery/email.
- **Storefront Profile, Addresses, Orders, Product Details:** Hardcoded fallback defaults (`Alex Morgan`), missing Edit Address & Cancel Order UIs, missing `aria-label`/`aria-pressed` on color swatches, error swallowing on order/return detail pages.
- **Notifications & Queues:** M3.5 FCM + `push_outbox` implemented in code, but migrations rolled back (`Pending`) due to MariaDB blocker and Hostinger email queue cron is not yet configured.

---

## 5. Completely Missing Functionality

1. **Return Photo Multipart Upload (Backend + Frontend):** Real file upload (`UploadedFile` + `Storage`) and validation in `ReturnController::store()` + `ReturnService`, plus actual `FormData` upload in `returns/new/page.tsx`.
2. **Reports & Analytics Module:** `ReportController`, date-range revenue/orders/returns/tax/shipping reports, and CSV export.
3. **Tax Rules Engine:** Multi-region/country/state tax rates & tax classes beyond a single flat `tax_rate_percentage`.
4. **Role & Permission CRUD UI:** Admin interface to create/edit roles and assign granular permissions.
5. **SEO Infrastructure:** `sitemap.ts`, `robots.ts`, `metadataBase`, `openGraph`, and `generateMetadata` on product/category/blog/shop pages.
6. **Admin Contact Reply:** Email reply workflow from `Admin\ContactController`.
7. **Automated Tests for Core Commerce CRUD & Storefront:** No PHPUnit tests for Products, Categories, Brands, Coupons, Inventory, Shipping, Settings, or Returns, and no ESLint-clean frontend CI.

---

## 6. Existing Bugs & Unresolved Problems

1. **XSS Vulnerability (`RESOLVED in M1.1`):** `resources/js/app/blog/[slug]/page.tsx:96` now sanitizes `post.content` with `sanitizeHtml()`, and `resources/js/lib/sanitize.ts` was hardened against `<svg>`, `<math>`, `<style>`, nested tags, unquoted/entity-encoded `javascript:` URLs, `srcdoc`, `formaction`, `style` expressions, and slash-separated event handlers.
2. **Inventory Filter Bypass (`RESOLVED in M1.2`):** `app/Http/Controllers/Admin/InventoryController.php` now wraps product/variant `whereHas`/`orWhereHas` clauses inside `$query->where(...)` in `buildIndexQuery()` (verified via `InventoryQueryFilterTest`, 5 passed / 11 assertions; DB execution deferred under MariaDB restriction).
3. **Checkout Cart Loss (`FIXED in M1.3 — E2E Pending`):** `checkout/page.tsx` now preserves cart & guest fields during redirect gateways and clears cart only on confirmed non-redirect placement or verified `payment/success`.
4. **Checkout Inline Sign-In Form Bug (`FIXED in M1.3`):** Section 1 `authMode === "sign_in"` now uses an isolated `<form onSubmit={handleInlineLogin}>`, while Sections 2–5 use `<form id="checkout-order-form">`.
5. **Checkout Coupon Ignored (`FIXED in M1.3`):** `checkout/page.tsx` now initializes `appliedCoupon` from `useCartStore.coupon` and syncs apply/remove/rejections back to `useCartStore`.
6. **Order Confirmation Hardcoded Status (`RESOLVED in M2.1`):** `order-confirmation/[orderId]/page.tsx` now renders dynamic payment status badges, step-2 copy, and amount labels from `order.paymentStatus` via `resources/js/lib/payment-status.ts`.
7. **Return Approval Dummy URLs (`app/Services/ReturnService.php:119-120`):** Generates fake `shipping.wearday.com` label PDF URL and random tracking string.
8. **Null-Payment Refund Status Mismatch (`app/Services/ReturnService.php:193-223`):** `ReturnRequest` becomes `REFUNDED` while `Refund` stays `'approved'` if `latestPayment` is null.
9. **Category Slug Collision (`app/Http/Controllers/Admin/CategoryController.php:67`):** `Str::slug()` without uniqueness suffix can throw SQL unique constraint error.
10. **Order Tracking Unknown Status (`RESOLVED in M2.3`):** `track/page.tsx` now uses `getOrderTrackingState()` (`order-tracking.ts`), handling `cancelled`, `payment_received_stock_unavailable`, refunded, and unknown statuses without showing `"Stage 0 of 8"`; `orders/[id]/page.tsx`, `track/page.tsx`, and `returns/[id]/page.tsx` now classify 404, 401/403, network, and 500 errors via `classifyApiError()`.

---

## 7. Frontend / Backend Integration Issues

- **Wishlist:** *(M3.1 Fixed)* `WishlistService` and `useWishlistStore` now connect to `/api/v1/wishlist*`; hardcoded IDs & `localStorage` removed (`WishlistApiTest` pending MySQL; move-to-bag deferred).
- **Return Photos:** Backend expects `items.*.images` URL array; frontend only saves filename string in React state.
- **Security 2FA & Account Deletion:** Frontend 2FA is fake local state; backend `POST /auth/delete-account-request` has no frontend UI.
- **Address Edit & Order Cancel:** Backend `PUT /auth/addresses/{id}` and `POST /orders/{orderNumber}/cancel` exist (`AuthService.updateAddress`, `OrdersService.cancelOrder`), but no UI triggers them.
- **Stubbed Method:** `OrdersService.updateOrderStatus` (`resources/js/services/orders.service.ts:46-52`) is an empty stub.
- **Guest Order Confirmation:** `order-confirmation/[orderId]/page.tsx:27` calls authenticated `GET /orders/{id}`, failing for unauthenticated guest checkouts.

---

## 8. Database Issues

- **Engine Non-Compliance (`BLOCKED`):** Local XAMPP runs `10.4.32-MariaDB` (`mariadb.org binary distribution`) instead of MySQL. Both `fashion_ecommerce` and `fashion_ecommerce_test` reside on this MariaDB instance.
- **Pending Migrations:** `2026_12_07_000005_add_audience_to_notifications_and_create_push_tokens_table` and `2026_12_07_000006_create_push_outbox_table` are `Pending` after rollback.
- **Missing DB-Level Dedupe Constraint on `notifications`:** `notifications.data` is `text`; deduplication relies on JSON path query `where('data->dedupe_key', ...)` without a unique index.

---

## 9. Testing and Build Status

| Check | Command | Observed Result |
| :--- | :--- | :--- |
| **Non-DB Unit Tests** | `php artisan test tests/Unit/FcmServiceTest.php` | **PASSED** (`4` tests, `13` assertions) |
| **DB Feature Tests** | `php artisan test` (`12` Feature test files) | **BLOCKED / NOT RUN** (local DB is `10.4.32-MariaDB`; MySQL required) |
| **TypeScript** | `npx tsc --noEmit` | **PASSED** (`0` errors) |
| **Next.js Build** | `npm run build` | **FAILED** (exit code `1` at `/new-arrivals` prerender due to offline API `http://192.168.100.106:8000/api/v1`; compilation & TS passed) |
| **ESLint** | `npm run lint` | **FAILED** (`221` problems: `122` errors, `99` warnings — `@typescript-eslint/no-explicit-any`, `react-hooks/set-state-in-effect`, unused vars) |

---

## 10. External Integration Work Intentionally Deferred

Per project restrictions, the following external integrations are **not** to be connected in this phase:
- **Stripe & PayPal live keys/accounts** (keep `TestGateway` & mocked/sandbox internal flows).
- **Firebase live project credentials & VAPID keys** (keep `FCM_ENABLED=false` until credentials are provided).
- **External SMTP / Mailgun / Postmark / SES providers** (keep internal `Mail::queue` + `EmailLog`).
- **External shipping carrier APIs** (FedEx/UPS/DHL rate & label APIs).

---

## 11. Dependencies & Blockers

1. **MySQL Server Requirement:** Replace/configure an actual MySQL 8.0+ server for `fashion_ecommerce` and `fashion_ecommerce_test` (currently `10.4.32-MariaDB`) before running migrations or Feature tests.
2. **Next.js Hosting vs. Hostinger Single Web Hosting:** Hostinger Single Web Hosting cannot run `next start` (Node.js SSR) or Supervisor (`queue:work`). Storefront hosting origin and Hostinger hPanel cron (`schedule:run` + `queue:work --stop-when-empty`) must be finalized.
3. **Offline Build Coupling:** `next build` requires either resilient dynamic rendering (`export const dynamic = "force-dynamic"` / graceful fallback) on catalog/CMS routes or a reachable API during build.

---

## 12. Prioritized Development Roadmap (Remaining Tasks)

### Task Register

| Task ID | Module | Exact Functionality Required | Status | Missing / Broken | Files / Components Involved | Dependencies | Priority | Acceptance Criteria | How It Should Be Tested |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TASK-01** | Database / Infra | Provision MySQL 8.0+ for dev & test DBs, run pending M3.5 migrations | `BLOCKED` | Local server is `10.4.32-MariaDB`; M3.5 migrations `Pending` | `.env`, `phpunit.xml`, `2026_12_07_000005_*`, `2026_12_07_000006_*` | MySQL 8.0+ instance | **Critical** | `SELECT VERSION()` reports MySQL; `migrate:status` shows all Ran; all 13 test files execute cleanly | `php artisan migrate`, `php artisan test` |
| **TASK-02** | Security / Blog | Sanitize blog HTML before rendering | `COMPLETED` *(M1.1)* | Fixed: `sanitizeHtml()` hardened & applied in `blog/[slug]/page.tsx` | `resources/js/app/blog/[slug]/page.tsx:96`, `resources/js/lib/sanitize.ts` | None | **Critical** | `<script>` / event-handler XSS payloads stripped before DOM render | 7/7 XSS vector tests passed; `tsc --noEmit` & targeted ESLint passed |
| **TASK-03** | Admin Inventory | Fix `low_stock=1` + `search` query grouping | `COMPLETED` *(M1.2)* | Fixed: `buildIndexQuery()` groups `(product OR variant)` inside `where(...)` | `app/Http/Controllers/Admin/InventoryController.php`, `tests/Unit/InventoryQueryFilterTest.php` | None *(DB test deferred to TASK-01)* | **Critical** | Searching while `low_stock=1` returns only matching low-stock items | `InventoryQueryFilterTest` passed (5/5, 11 assertions); live DB query test deferred until MySQL available |
| **TASK-04** | Storefront Checkout | Carry cart coupon to checkout; fix inline login `Enter` submit; clear cart only after payment confirmation | `PARTIAL` *(M1.3 Code Fixed)* | Code fixed (`checkout/page.tsx`, `payment/success`, `payment/cancel`); live E2E & gateway tests pending API/MySQL | `resources/js/app/checkout/page.tsx`, `payment/success/page.tsx`, `payment/cancel/page.tsx` | TASK-01 | **Critical** | Cancelling payment preserves cart; `Enter` in login submits login; cart coupon applies | `tsc --noEmit` passed; E2E pending live API & MySQL |
| **TASK-05** | Order Confirmation | Display real `order.paymentStatus`; support guest order lookup safely | `PARTIAL` *(M2.1 + M2.2 Code Complete)* | Payment status (`M2.1`) & hashed guest confirmation token (`M2.2`) implemented; pending migration `2026_12_07_000007` & live E2E on MySQL | `Order.php`, `CheckoutService.php`, `OrderService.php`, `OrderController.php`, `order-confirmation/[orderId]/page.tsx` | TASK-01 | **High** | Paid orders show Paid; guest confirmation displays order summary via hashed token | `OrderConfirmationTokenTest` (5/5, 15 assertions) & `tsc` passed; live E2E pending MySQL |
| **TASK-06** | Wishlist | Connect `wishlist-store.ts` and `wishlist.service.ts` to `/api/v1/wishlist`; fix `handleMoveToBag` `await` & stock | `PARTIAL` *(M3.1 + M3.2 Code Complete)* | M3.1 API connection + M3.2 variant selection, `addItem` rollback, & `WishlistApiTest.php` completed; DB tests blocked on MariaDB | `wishlist-store.ts`, `wishlist.service.ts`, `cart-store.ts`, `account/wishlist/page.tsx`, `WishlistController.php`, `WishlistApiTest.php` | TASK-01 | **High** | Authenticated wishlist persists in DB; move-to-bag validates stock & retains on error | `verify_m31_wishlist.js` (5/5), `verify_m32_move_to_cart.js` (3/3), `tsc` passed; `WishlistApiTest` pending MySQL |
| **TASK-07** | Returns & Storage | Implement real multipart return photo upload (backend + frontend); remove dummy label URLs; fix null-payment refund edge case | `IMPLEMENTED` *(M4.1–M4.4 Complete; DB Tests Blocked on MariaDB)* | Backend multipart upload (`M4.1`), frontend `FormData` upload & protected previews (`M4.2`), admin photo review & removal of dummy `shipping.wearday.com` label/random tracking (`M4.3`), and null-payment `manual_required` refund handling, duplicate-refund guards, canonical `ReturnStatus` transitions, & frontend/backend status alignment (`M4.4`) implemented | `ReturnPhotoService.php`, `ReturnController.php`, `Admin/ReturnController.php`, `ReturnService.php`, `PaymentRefundService.php`, `ReturnStatus.php`, `ReturnRequest.php`, `ReturnResource.php`, `return.ts`, `constants/index.ts`, `returns.service.ts`, `account/returns/new/page.tsx`, `account/returns/[id]/page.tsx`, `admin/returns/show.blade.php` | TASK-01 | **High** | Photos upload via `FormData`, stream behind auth, approvals never fabricate shipping data, and null-payment refunds record `manual_required` without marking return `refunded` | `ReturnPhotoServiceTest` (4/4), `AdminReturnReviewAndApprovalTest` (5/5), `ReturnRefundAndStatusTest` (8/8), `verify_m42_return_upload.js` (4/4), & `tsc --noEmit` passed; DB integration tests blocked on `10.4.32-MariaDB` |
| **TASK-08** | Account Security & Profile | Remove fake client 2FA toggle (or label clearly/remove); add Account Deletion UI; remove `"Alex Morgan"` hardcoded defaults; add Edit Address & Cancel Order UIs | `IMPLEMENTED` *(M5.1–M5.4 Complete; DB Tests Blocked on MariaDB)* | M5.1 (profile hydration), M5.2 (Edit Address UI), M5.3 (Cancel Order UI), & M5.4 (removed fake 2FA toggle, added password-verified Account Deletion Request UI + active-order/return/duplicate guards) complete | `app/account/security/page.tsx`, `profile/page.tsx`, `layout.tsx`, `auth-store.ts`, `auth.service.ts`, `orders.service.ts`, `OrderResource.php`, `UserResource.php`, `AuthController.php`, `AuthService.php`, `addresses/page.tsx`, `orders/[id]/page.tsx` | None | **High** | Profile/address hydrate from API without fake defaults; Edit Address & Cancel Order call existing APIs; Account Deletion calls `/auth/delete-account-request` | `verify_m51_profile_hydration.js` (6/6), `verify_m52_address_edit.js` (4/4), `verify_m53_order_cancel.js` (4/4), `verify_m54_security_deletion.js` (3/3), `CustomerAddressOwnershipTest` (2/2), `OrderCancellationCapabilityTest` (1/1), `AccountDeletionRequestTest` (5/5), & `tsc --noEmit` passed; DB integration tests blocked on `10.4.32-MariaDB` |
| **TASK-09** | Build & Offline Resilience | Decouple Next.js `next build` from requiring live Laravel API on `/new-arrivals` & catalog routes | `COMPLETED` *(M6.1–M6.3 Verified; Live DB Data Blocked on MySQL 8.0+)* | M6.2 decoupled `/new-arrivals`, `/best-sellers`, `/sale`, `/trending`, `/blog`, & `/blog/[slug]` from build-time API calls (`force-dynamic` + runtime `try/catch`); M6.3 verified offline `npm run build` (37/37 routes), `next start` HTTP 200 controlled fallback rendering, `auth/me` 401, & zero server-secret leakage; Hostinger Single Web Hosting vs Node `next start` remains a deployment architecture blocker | `resources/js/app/new-arrivals/page.tsx`, `best-sellers/page.tsx`, `sale/page.tsx`, `trending/page.tsx`, `blog/page.tsx`, `blog/[slug]/page.tsx` | None | **High** | `npm run build` exits 0 even when backend API is unreachable | `npm run build` offline (exit 0, 37/37 routes), `tsc --noEmit` (exit 0), `eslint` (0 errors), & `next start` + `artisan serve` runtime probe passed; live DB catalog responses blocked on `10.4.32-MariaDB` |
| **TASK-10** | Admin CRUD Completion | Add `edit`/`update` to Categories, Brands, Coupons (+ dates/scopes); fix Category slug uniqueness; add `create`/`delete` to Shipping Methods + Shipping Zones CRUD; add Banner CRUD & HomepageSection/TrustBadge CRUD | `IMPLEMENTED` *(M7.1–M7.8 Complete; DB Tests Blocked on MariaDB)* | All 8 admin CRUD modules complete: Categories (`M7.1`), Brands (`M7.2`), Coupons + dates & product/category scopes (`M7.3–M7.4`), Shipping Methods & Zones (`M7.5–M7.6`), Banners (`M7.7`), and HomepageSection & TrustBadge (`M7.8`) | `CategoryController`, `BrandController`, `CouponController`, `ShippingController`, `CmsController`, `routes/web.php`, `resources/views/admin/*` | TASK-01 | **High** | Full CRUD works for Categories, Brands, Coupons, Shipping, Banners/Sections | 8 non-DB PHPUnit suites (33 tests) & `tsc --noEmit` passed; DB feature tests pending MySQL 8.0+ |
| **TASK-11** | Admin Settings & Newsletter | Add validation + checkbox handling + metadata preservation to `SettingController::update`; email/return unsubscribe token on Newsletter signup | `IMPLEMENTED` *(M8.1–M8.2 Complete; DB Tests Blocked on MariaDB)* | M8.1 complete (`SettingController` allowlists & validates all 13 settings, normalizes boolean checkboxes, preserves metadata); M8.2 complete (`NewsletterController` queues `NewsletterSubscriptionMail` with `$rawToken` link inside `DB::transaction`, logs `EmailLog` without raw token, returns 503 on mail failure, validates 64-hex token on unsubscribe, + storefront `/unsubscribe` page) | `SettingController.php`, `Setting.php`, `resources/views/admin/settings/index.blade.php`, `NewsletterController.php`, `NewsletterSubscriptionMail.php`, `emails/newsletter/subscribed.blade.php`, `newsletter.service.ts`, `app/unsubscribe/*` | TASK-01 | **Medium** | Invalid settings rejected with 422; checkboxes toggle off cleanly; newsletter subscriber receives unsubscribe link | `AdminSettingsValidationTest` (4/4), `NewsletterUnsubscribeTokenTest` (6/6), & `tsc --noEmit` passed; DB integration tests blocked on `10.4.32-MariaDB` |
| **TASK-12** | Tax Management | Implement configurable tax rules (country/state/rate/taxable) or document flat-rate scope | `MISSING` | Only flat `tax_rate_percentage` setting exists | `CheckoutService.php:169-171`, new `TaxRate` model/migration/controller/views | TASK-01 | **Medium** | Checkout calculates tax accurately per configured region/rule | Unit + Feature tests |
| **TASK-13** | Reports & Analytics | Implement `ReportController` (sales by date range, category/product breakdown, tax/shipping/refunds, CSV export) | `IMPLEMENTED` *(M8.4 Complete; DB Tests Blocked on MariaDB)* | M8.4 complete: `AdminReportService` & `ReportController` compute real-order pipeline counts, per-currency Gross/Discounts/Processed Refunds/Net Sales/Shipping/Tax/AOV, daily sales & new customers in store timezone, historical `order_items` product/category aggregations, and formula-safe CSV exports gated by `payments.view` | `AdminReportService.php`, `ReportController.php`, `routes/web.php`, `resources/views/admin/layouts/app.blade.php`, `resources/views/admin/reports/index.blade.php`, `AdminReportServiceTest.php` | TASK-01 | **Medium** | Authorized admins can filter date ranges and export CSVs; unauthorized staff get 403 | `AdminReportServiceTest` (9/9, 54 assertions) passed; DB integration tests blocked on `10.4.32-MariaDB` |
| **TASK-14** | Roles & Permissions UI | Add Role & Permission CRUD UI in Admin Portal | `IMPLEMENTED` *(M8.5 Complete; DB Tests Blocked on MariaDB)* | M8.5 complete: `RoleController` & `admin/roles/*` views implement listing, detail, create, edit, and safe delete for custom roles with module-grouped permission checkboxes, `UserRole` system-role protection, non-Super-Admin privilege-escalation/self-role guards, and `ActivityLog` auditing under `permission:admin_users.manage` | `RoleController.php`, `routes/web.php`, `resources/views/admin/layouts/app.blade.php`, `resources/views/admin/roles/*`, `RoleManagementAuthorizationTest.php` | TASK-01 | **Medium** | Super-admin can create/update role permissions; enforced immediately on routes | `RoleManagementAuthorizationTest` (8/8, 29 assertions) passed; DB integration tests blocked on `10.4.32-MariaDB` |
| **TASK-15** | Admin Contact Reply & Product Swatches *(M2.3 + M9.1 Fixed)* | Add admin email reply action on Contact messages; fix swatch `aria-label` | `PARTIAL` *(M9.1 Contact Reply Complete; Swatch `aria-label` Pending)* | M2.3 tracking/errors fixed; M9.1 complete (`ContactReply` migration/model, `ContactReplyMail` + escaped template, `ContactController::reply()` with `customers.manage`, `idempotency_key`, `EmailLog`, `ActivityLog`, & `contacts/show.blade.php` reply UI + history); swatch `aria-label` pending (`M9.2`) | `ContactController.php`, `ContactMessage.php`, `ContactReply.php`, `ContactReplyMail.php`, `emails/contact/reply.blade.php`, `contacts/show.blade.php`, `routes/web.php`, `AdminContactReplyTest.php` | TASK-01 | **Low** | Contact reply queues email + `EmailLog`; swatches accessible | `AdminContactReplyTest` (7/7, 18 assertions) passed; DB migration/feature tests blocked on `10.4.32-MariaDB`; M9.2 pending |
| **TASK-16** | Internal Cron & Queue Hardening | Add `queue:work --stop-when-empty` cron schedule + `push_outbox` unit/feature tests | `IMPLEMENTED` *(M9.2–M9.3 Complete; Live Hostinger Cron & DB Tests Pending)* | M9.2 complete (`HardenedQueuedMailable` on all 8 Mailables, listener timeouts + idempotent `SendOrderConfirmationListener`, bounded `queue:work --stop-when-empty` in `console.php`, Hostinger cron/Supervisor docs); M9.3 complete (`FcmService::processOutbox()` malformed payload guard, consistent exponential backoff, secret-free error logging, `NotificationService` `firstOrCreate` outbox deduplication, & `PushOutboxReliabilityTest`) | `HardenedQueuedMailable.php`, `app/Mail/*.php`, `app/Listeners/*.php`, `FcmService.php`, `NotificationService.php`, `routes/console.php`, `deploy/DEPLOYMENT.md`, `QueueAndEmailHardeningTest.php`, `PushOutboxReliabilityTest.php`, `FcmServiceTest.php` | TASK-01 | **High** | `processOutbox()` retry/lease/idempotency tested; queued email cron documented/verified | `QueueAndEmailHardeningTest` (5/5, 60 assertions), `PushOutboxReliabilityTest` (6/6, 9 assertions), & `FcmServiceTest::test_process_outbox_skips_cleanly_when_fcm_is_unconfigured` (1/1, 5 assertions) passed; DB-backed `FcmServiceTest`, pending migrations (`000005`/`000006`), & live Hostinger cron/FCM unverified |
| **TASK-17** | Test Coverage & Lint Cleanup | Restore missing CRUD/Storefront Feature tests (Products, Categories, Brands, Coupons, Inventory, Shipping, Returns, Settings) and resolve `122` ESLint errors / `99` warnings | `IMPLEMENTED` *(M10.1–M10.2 Complete; DB Feature Tests Pending MySQL 8.0+)* | M10.1 complete (restored `.github/workflows/ci.yml` with `mysql:8.0`, `TestCase.php` MySQL 8.0+ guard, `phpunit.xml`, `DatabaseSafetyGuardTest`, `ProductCategoryBrandCrudTest`, `InventoryManagementFeatureTest`, `OrderAndCheckoutFeatureTest`, & `CouponAndShippingFeatureTest`); M10.2 complete (resolved all `117` ESLint errors & `75` warnings across 60 frontend files without weakening rules) | `.github/workflows/ci.yml`, `phpunit.xml`, `tests/TestCase.php`, `tests/Feature/*`, `resources/js/**/*` | TASK-01 | **Medium** | `npm run lint` exits 0; all core modules covered by PHPUnit tests | `npm run lint` (0 errors, 0 warnings), `npx tsc --noEmit` (exit 0), `npm run build` (exit 0, 38/38 routes), `DatabaseSafetyGuardTest` (4/4), & `FcmServiceTest` (5/5) passed; DB-backed Feature tests blocked locally until MySQL 8.0+ is running |
| **TASK-18** | SEO & Metadata | Add `sitemap.ts`, `robots.ts`, `metadataBase`, `openGraph`, and `generateMetadata` on product/category/blog/shop pages | `MISSING` | Only `layout.tsx`, `faq`, `pages/[slug]` have metadata | `resources/js/app/**` | None | **Low** | `/sitemap.xml`, `/robots.txt`, and dynamic OG/meta tags render cleanly | `next build` + curl/HTML check |
