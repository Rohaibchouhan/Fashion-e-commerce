# Phase 1B — Payment Scope Analysis

**Project:** WearDay Fashion E-Commerce (`G:\Fashion e-commerce`)  
**Date:** 2026-12-05

---

## 1. Chronological Payment Evolution

| Date / Commit | What Existed | Real vs. Stub |
|---|---|---|
| **Nov 14–16 (`019981b`)** | **Backend:** `payments`, `payment_transactions`, `refunds`, `refund_transactions`; `PaymentService` supporting `CardGateway`, `BankTransferGateway`, `CodGateway`; `PaymentWebhookController`.<br>**Frontend (`/checkout`):** Offered **only** `card` ("Credit Card"), `apple_pay` ("Apple Pay"), and `paypal` ("PayPal") — **no COD or Bank Transfer in UI**. | **100% Stubs.** `CardGateway` returned `$isSuccessful = true` with `TXN_CARD_*`; `BankTransferGateway` hardcoded JPMorgan Chase dummy details; `paypal` fell through to `CardGateway`. |
| **Nov 17 (`4574b17`)** | Added `TestGateway`, `is_test` columns (`2026_11_17_210000`), and `Admin\PaymentController::simulateTestPayment`. | **Internal Simulator.** |
| **Nov 20 (`06c28e2`)** | `Prompt/Do not read this` committed: 1,730-line spec for a 5-gateway **Payment Operations & Gateway Management System** (Stripe, PayPal, Bank Transfer, COD, Test Gateway + 8-section Admin UI + durable refund outbox). | **Engineering Specification** (deleted Nov 24 in `aca2839`). |
| **Dec 5 (Uncommitted)** | `2026_12_05_100000_upgrade_multi_provider_payment_architecture.php` (`payment_providers`, `payment_webhook_events`, `payment_status_histories`), `PaymentManager`, `StripeGateway`, `PayPalGateway`, `BankGateway` (`coming_soon`), `PaymentApiController`, `PaymentSystemTest`, and updated `/checkout` + `/checkout/payment/success`. | **Partial implementation of Nov 20 spec.** Passes 9 `Http::fake()` tests; **not tested against live Stripe/PayPal sandboxes**. |

---

## 2. Scope Classification of Payment Capabilities

1. **Online Card Checkout (Strongly Supported Inference):** Front-and-center in `019981b` `/checkout` and `2026_11_14_170010`. Required for any e-commerce launch, though the specific PSP (Stripe) is inferred from code rather than a signed SOW.
2. **PayPal & Apple Pay (Unverified Requirement):** Appeared in `019981b` checkout UI (`apple_pay`, `paypal`) with no backend SDK; PayPal was implemented on Dec 5, while Apple Pay is mapped to `stripe` in `PaymentManager`. Client launch approval is **unverified**.
3. **Cash on Delivery (COD) & Bank Transfer (Unverified Requirement):** Existed in `019981b` backend `PaymentService` but **not** in `019981b` frontend checkout UI. COD is now enabled by default in `PaymentManager::ensureProvidersSeeded()`, while `BankGateway` is `coming_soon`. Client approval is **unverified**.
4. **Refunds (`refunds`, `RefundController`) (Unverified Requirement):** Tables and admin UI existed in `019981b`, but whether automated PSP refunds vs. manual dashboard refunds were required for v1 is **unverified**.
5. **December 5 Multi-Provider Architecture — Split Classification:**
   - **Technical Improvements:** Replacing stub `CardGateway` with real `StripeGateway` Checkout Sessions, HMAC-SHA256 webhook signature verification, `payment_webhook_events` deduplication, encrypted credential storage, and test/live isolation.
   - **Scope Extensions (Additional Business Functionality):** Configurable multi-provider Admin UI (`/admin/payments/providers`), runtime environment switching (`/admin/payments/environment`), and multi-gateway orchestration beyond a single launch PSP (derived from the Nov 20 `Prompt/Do not read this` spec).
