<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\PaymentOutcomeEvent;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\CartService;
use App\Services\InventoryService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentTransactionService
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Initiate a payment for an order using the configured provider and environment.
     */
    public function initiateOrderPayment(Order $order, string $providerOrMethod, array $paymentData = []): Payment
    {
        $providerCode = $this->paymentManager->normalizeProviderCode($providerOrMethod);

        if (!$this->paymentManager->isProviderEnabled($providerCode)) {
            throw new Exception("Payment method '{$providerCode}' is currently disabled.");
        }

        $idempotencyKey = $paymentData['idempotency_key']
            ?? ('pay_' . $order->order_number . '_' . $providerCode . '_' . Str::random(8));

        // Idempotent replay check on payment idempotency_key
        $existing = Payment::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        // Prevent duplicate payment initiation if order is already paid
        if ($order->payment_status === PaymentStatus::PAID) {
            throw new Exception("Order #{$order->order_number} has already been paid.");
        }

        $environment = $this->paymentManager->resolveEnvironmentForProvider($providerCode);
        $credentials = $this->paymentManager->getCredentials($providerCode, $environment);
        $gateway = $this->paymentManager->gateway($providerCode);

        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
        $returnUrl = $paymentData['return_url']
            ?? "{$frontendUrl}/checkout/payment/success?order={$order->order_number}&provider={$providerCode}";
        $cancelUrl = $paymentData['cancel_url']
            ?? "{$frontendUrl}/checkout/payment/cancel?order={$order->order_number}&provider={$providerCode}";

        return DB::transaction(function () use (
            $order,
            $providerCode,
            $paymentData,
            $idempotencyKey,
            $environment,
            $credentials,
            $gateway,
            $returnUrl,
            $cancelUrl
        ) {
            $orderLocked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($orderLocked->payment_status === PaymentStatus::PAID) {
                throw new Exception("Order #{$orderLocked->order_number} has already been paid.");
            }

            $isTest = ($environment === 'test') || ($providerCode === 'test');

            // Create initial payment record first so its ID can be embedded in provider metadata
            $payment = Payment::create([
                'order_id' => $orderLocked->id,
                'payment_method' => $providerCode,
                'provider' => $providerCode,
                'transaction_id' => null,
                'idempotency_key' => $idempotencyKey,
                'amount' => $orderLocked->total,
                'currency' => 'USD',
                'status' => PaymentStatus::PENDING,
                'is_test' => $isTest,
                'environment' => $environment,
                'cod_collection_status' => $providerCode === 'cod' ? 'pending' : null,
                'gateway_response' => ['status' => 'initiating', 'provider' => $providerCode],
            ]);

            $result = $gateway->initiatePayment($orderLocked, $paymentData, [
                'environment' => $environment,
                'credentials' => $credentials,
                'payment' => $payment,
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'idempotency_key' => $idempotencyKey,
            ]);

            $statusEnum = match ($result['status'] ?? 'pending') {
                'paid' => PaymentStatus::PAID,
                'failed' => PaymentStatus::FAILED,
                'cancelled' => PaymentStatus::CANCELLED,
                'authorized' => PaymentStatus::AUTHORIZED,
                default => PaymentStatus::PENDING,
            };

            $txnId = $result['transaction_id'] ?? $result['provider_checkout_id'] ?? null;

            $payment->update([
                'transaction_id' => $txnId,
                'provider_checkout_id' => $result['provider_checkout_id'] ?? null,
                'provider_payment_id' => $result['provider_payment_id'] ?? null,
                'status' => $statusEnum,
                'is_test' => $isTest || !empty($result['is_test']),
                'gateway_response' => $this->sanitizePayload($result),
                'failure_reason' => ($statusEnum === PaymentStatus::FAILED) ? ($result['message'] ?? 'Payment failed') : null,
                'paid_at' => ($statusEnum === PaymentStatus::PAID) ? now() : null,
            ]);

            PaymentTransaction::create([
                'payment_id' => $payment->id,
                'provider' => $providerCode,
                'type' => $statusEnum === PaymentStatus::PAID ? 'capture' : 'authorization',
                'amount' => $orderLocked->total,
                'currency' => $payment->currency,
                'reference_id' => $txnId,
                'idempotency_key' => $idempotencyKey,
                'status' => ($statusEnum === PaymentStatus::PAID) ? 'success' : (($statusEnum === PaymentStatus::FAILED) ? 'failed' : 'pending'),
                'is_test' => $payment->is_test,
                'environment' => $environment,
                'raw_payload' => $this->sanitizePayload($result),
                'notes' => $result['message'] ?? null,
            ]);

            $this->recordStatusHistory(
                $payment,
                null,
                $statusEnum->value,
                'initiated',
                null,
                $result['message'] ?? "Payment initiated via {$providerCode} ({$environment}).",
                ['provider_checkout_id' => $payment->provider_checkout_id]
            );

            if ($statusEnum === PaymentStatus::PAID) {
                $this->inventoryService->commitReservationsForOrder($orderLocked->id);
                $orderLocked->update([
                    'payment_status' => PaymentStatus::PAID,
                    'status' => OrderStatus::CONFIRMED,
                    'payment_last4' => $result['last4'] ?? $orderLocked->payment_last4,
                ]);
                $orderLocked->statusHistories()->create([
                    'previous_status' => OrderStatus::PLACED->value,
                    'new_status' => OrderStatus::CONFIRMED->value,
                    'label' => 'Payment Verified & Confirmed',
                    'description' => ($payment->is_test ? '[TEST] ' : '') . "Payment captured via " . strtoupper($providerCode) . " (Txn: {$txnId}).",
                ]);
            }

            return $payment->fresh();
        }, 3);
    }

    /**
     * Authoritatively verify a return URL callback on the server (Stripe Session or PayPal Order Capture).
     * Never trusts frontend status query parameters alone.
     */
    public function verifyReturnAndCapture(Order $order, string $providerOrMethod, array $payload = []): Payment
    {
        $providerCode = $this->paymentManager->normalizeProviderCode($providerOrMethod);
        $payment = $order->payments()
            ->where('provider', $providerCode)
            ->latest()
            ->first() ?? $order->latestPayment;

        if (!$payment) {
            throw new Exception("No payment record found for Order #{$order->order_number}.");
        }

        if ($payment->status === PaymentStatus::PAID && $order->payment_status === PaymentStatus::PAID) {
            return $payment;
        }

        $environment = $payment->environment ?? ($payment->is_test ? 'test' : 'live');
        $credentials = $this->paymentManager->getCredentials($providerCode, $environment);
        $gateway = $this->paymentManager->gateway($providerCode);

        $verification = $gateway->captureOrVerifyReturn($payment, $payload, $credentials, $environment);

        if (empty($verification['verified'])) {
            $status = $verification['status'] ?? 'pending';
            if ($status === 'failed' || $status === 'cancelled') {
                $this->markPaymentFailedOrCancelled(
                    $payment,
                    $status === 'cancelled' ? PaymentStatus::CANCELLED : PaymentStatus::FAILED,
                    $verification['message'] ?? 'Payment was not completed.',
                    $verification['raw'] ?? $payload
                );
            }
            throw new Exception($verification['message'] ?? 'Payment could not be verified.');
        }

        $this->validateAmountAndCurrency($payment, $verification['amount'] ?? null, $verification['currency'] ?? null);

        $txnId = $verification['transaction_id'] ?? $verification['provider_payment_id'] ?? $payment->transaction_id;

        return $this->confirmPaymentPaid(
            $order,
            $payment,
            $txnId,
            $verification['provider_payment_id'] ?? null,
            $verification['raw'] ?? $payload,
            'return_verified'
        );
    }

    /**
     * Confirm a payment as PAID atomically, committing inventory reservations once.
     */
    public function confirmPaymentPaid(
        Order $order,
        Payment $payment,
        string $transactionId,
        ?string $providerPaymentId = null,
        array $rawPayload = [],
        string $eventType = 'capture'
    ): Payment {
        return DB::transaction(function () use ($order, $payment, $transactionId, $providerPaymentId, $rawPayload, $eventType) {
            $orderLocked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            $paymentLocked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($orderLocked->payment_status === PaymentStatus::PAID && $paymentLocked->status === PaymentStatus::PAID) {
                return $paymentLocked;
            }

            if ($orderLocked->status === OrderStatus::CANCELLED) {
                throw new Exception("Cannot confirm payment: Order #{$orderLocked->order_number} has already been cancelled.");
            }

            // Transaction reference uniqueness across different orders
            $reused = Payment::where('transaction_id', $transactionId)
                ->where('order_id', '!=', $orderLocked->id)
                ->exists();
            if ($reused) {
                throw new Exception("Transaction reference '{$transactionId}' is already associated with another order.");
            }

            $this->inventoryService->commitReservationsForOrder($orderLocked->id);

            $prevStatus = $paymentLocked->status->value;

            $paymentLocked->update([
                'status' => PaymentStatus::PAID,
                'transaction_id' => $transactionId,
                'provider_payment_id' => $providerPaymentId ?? $paymentLocked->provider_payment_id,
                'paid_at' => $paymentLocked->paid_at ?? now(),
                'failure_reason' => null,
                'gateway_response' => array_merge((array) $paymentLocked->gateway_response, $this->sanitizePayload($rawPayload)),
            ]);

            $prevOrderStatus = $orderLocked->status->value;
            $newOrderStatus = $orderLocked->status === OrderStatus::PLACED ? OrderStatus::CONFIRMED : $orderLocked->status;

            $orderLocked->update([
                'payment_status' => PaymentStatus::PAID,
                'status' => $newOrderStatus,
            ]);

            // Clear customer/guest cart once payment transitions to PAID (duplicate callbacks exit early at L238).
            $this->clearOrderCart($orderLocked);

            PaymentTransaction::create([
                'payment_id' => $paymentLocked->id,
                'provider' => $paymentLocked->provider ?? $paymentLocked->payment_method,
                'type' => 'capture',
                'amount' => $paymentLocked->amount,
                'currency' => $paymentLocked->currency,
                'reference_id' => $transactionId,
                'status' => 'success',
                'is_test' => $paymentLocked->is_test,
                'environment' => $paymentLocked->environment ?? ($paymentLocked->is_test ? 'test' : 'live'),
                'raw_payload' => $this->sanitizePayload($rawPayload),
            ]);

            $this->recordStatusHistory(
                $paymentLocked,
                $prevStatus,
                PaymentStatus::PAID->value,
                $eventType,
                null,
                "Payment confirmed (Txn: {$transactionId}).",
                ['transaction_id' => $transactionId]
            );

            if ($prevOrderStatus !== OrderStatus::CONFIRMED->value && $newOrderStatus === OrderStatus::CONFIRMED) {
                $prefix = $paymentLocked->is_test ? '[TEST SANDBOX] ' : '';
                $orderLocked->statusHistories()->create([
                    'previous_status' => $prevOrderStatus,
                    'new_status' => OrderStatus::CONFIRMED->value,
                    'label' => 'Payment Verified & Confirmed',
                    'description' => "{$prefix}Payment confirmed via " . strtoupper((string) ($paymentLocked->provider ?? $paymentLocked->payment_method)) . " (Txn: {$transactionId}).",
                ]);
            }

            event(new PaymentOutcomeEvent($orderLocked, $paymentLocked, 'paid'));

            return $paymentLocked->fresh();
        }, 3);
    }

    /**
     * Mark a pending payment as failed or cancelled (never downgrades an already paid payment).
     */
    public function markPaymentFailedOrCancelled(
        Payment $payment,
        PaymentStatus $targetStatus,
        string $reason,
        array $rawPayload = [],
        string $eventType = 'failed'
    ): Payment {
        if (!in_array($targetStatus, [PaymentStatus::FAILED, PaymentStatus::CANCELLED], true)) {
            throw new Exception("Invalid target status for failure/cancellation.");
        }

        return DB::transaction(function () use ($payment, $targetStatus, $reason, $rawPayload, $eventType) {
            $paymentLocked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($paymentLocked->status === PaymentStatus::PAID) {
                return $paymentLocked;
            }

            $prev = $paymentLocked->status->value;
            $paymentLocked->update([
                'status' => $targetStatus,
                'failure_reason' => $reason,
                'gateway_response' => array_merge((array) $paymentLocked->gateway_response, $this->sanitizePayload($rawPayload)),
            ]);

            if ($paymentLocked->order && $paymentLocked->order->payment_status !== PaymentStatus::PAID) {
                $paymentLocked->order->update(['payment_status' => $targetStatus]);
            }

            PaymentTransaction::create([
                'payment_id' => $paymentLocked->id,
                'provider' => $paymentLocked->provider ?? $paymentLocked->payment_method,
                'type' => $targetStatus === PaymentStatus::CANCELLED ? 'void' : 'charge',
                'amount' => $paymentLocked->amount,
                'currency' => $paymentLocked->currency,
                'reference_id' => $paymentLocked->transaction_id,
                'status' => 'failed',
                'is_test' => $paymentLocked->is_test,
                'environment' => $paymentLocked->environment ?? ($paymentLocked->is_test ? 'test' : 'live'),
                'raw_payload' => $this->sanitizePayload($rawPayload),
                'notes' => $reason,
            ]);

            $this->recordStatusHistory(
                $paymentLocked,
                $prev,
                $targetStatus->value,
                $eventType,
                null,
                $reason
            );

            if ($prev !== $targetStatus->value && $paymentLocked->order) {
                $outcome = $targetStatus === PaymentStatus::CANCELLED ? 'cancelled' : 'failed';
                event(new PaymentOutcomeEvent($paymentLocked->order, $paymentLocked, $outcome, $reason));
            }

            return $paymentLocked->fresh();
        }, 3);
    }

    /**
     * Record Cash on Delivery (COD) collection outcome by an authorized administrator.
     */
    public function recordCodCollection(Payment $payment, string $collectionStatus, ?string $notes, User $actor): Payment
    {
        if (($payment->provider ?? $payment->payment_method) !== 'cod' && $payment->payment_method !== 'cash_on_delivery') {
            throw new Exception("COD collection can only be recorded for Cash on Delivery payments.");
        }

        if (!in_array($collectionStatus, ['collected', 'failed'], true)) {
            throw new Exception("Invalid COD collection status '{$collectionStatus}'. Must be 'collected' or 'failed'.");
        }

        return DB::transaction(function () use ($payment, $collectionStatus, $notes, $actor) {
            $paymentLocked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $orderLocked = Order::where('id', $paymentLocked->order_id)->lockForUpdate()->firstOrFail();

            if ($paymentLocked->status === PaymentStatus::PAID && $collectionStatus === 'collected') {
                return $paymentLocked;
            }

            $prevStatus = $paymentLocked->status->value;

            if ($collectionStatus === 'collected') {
                // Commit inventory reservations if still pending
                $this->inventoryService->commitReservationsForOrder($orderLocked->id);

                $paymentLocked->update([
                    'cod_collection_status' => 'collected',
                    'cod_collected_at' => now(),
                    'cod_collected_by' => $actor->id,
                    'cod_notes' => $notes,
                    'status' => PaymentStatus::PAID,
                    'paid_at' => now(),
                    'failure_reason' => null,
                ]);

                $orderLocked->update([
                    'payment_status' => PaymentStatus::PAID,
                ]);

                $this->clearOrderCart($orderLocked);

                PaymentTransaction::create([
                    'payment_id' => $paymentLocked->id,
                    'provider' => 'cod',
                    'type' => 'capture',
                    'amount' => $paymentLocked->amount,
                    'currency' => $paymentLocked->currency,
                    'reference_id' => $paymentLocked->transaction_id ?? ('COD-COL-' . $paymentLocked->id),
                    'status' => 'success',
                    'is_test' => $paymentLocked->is_test,
                    'environment' => $paymentLocked->environment ?? 'test',
                    'raw_payload' => ['collected_by' => $actor->id, 'notes' => $notes],
                    'notes' => $notes ?? 'Cash on delivery collected by administrator.',
                ]);

                $this->recordStatusHistory(
                    $paymentLocked,
                    $prevStatus,
                    PaymentStatus::PAID->value,
                    'cod_collected',
                    $actor->id,
                    'COD payment collected' . ($notes ? ": {$notes}" : '.')
                );

                ActivityLog::log(
                    'payment.cod_collected',
                    "COD payment collected for Order #{$orderLocked->order_number} (\${$paymentLocked->amount}).",
                    $paymentLocked,
                    ['order_id' => $orderLocked->id, 'notes' => $notes]
                );
            } else {
                $paymentLocked->update([
                    'cod_collection_status' => 'failed',
                    'cod_collected_by' => $actor->id,
                    'cod_notes' => $notes,
                    'status' => PaymentStatus::FAILED,
                    'failure_reason' => $notes ?? 'COD collection failed.',
                ]);

                if ($orderLocked->payment_status !== PaymentStatus::PAID) {
                    $orderLocked->update(['payment_status' => PaymentStatus::FAILED]);
                }

                PaymentTransaction::create([
                    'payment_id' => $paymentLocked->id,
                    'provider' => 'cod',
                    'type' => 'charge',
                    'amount' => $paymentLocked->amount,
                    'currency' => $paymentLocked->currency,
                    'reference_id' => $paymentLocked->transaction_id,
                    'status' => 'failed',
                    'is_test' => $paymentLocked->is_test,
                    'environment' => $paymentLocked->environment ?? 'test',
                    'raw_payload' => ['recorded_by' => $actor->id, 'notes' => $notes],
                    'notes' => $notes ?? 'COD collection failed.',
                ]);

                $this->recordStatusHistory(
                    $paymentLocked,
                    $prevStatus,
                    PaymentStatus::FAILED->value,
                    'cod_failed',
                    $actor->id,
                    'COD collection failed' . ($notes ? ": {$notes}" : '.')
                );

                ActivityLog::log(
                    'payment.cod_failed',
                    "COD collection marked failed for Order #{$orderLocked->order_number}.",
                    $paymentLocked,
                    ['order_id' => $orderLocked->id, 'notes' => $notes]
                );
            }

            return $paymentLocked->fresh();
        }, 3);
    }

    public function validateAmountAndCurrency(Payment $payment, ?float $amount, ?string $currency): void
    {
        if ($amount !== null && abs($amount - (float) $payment->amount) > 0.01) {
            throw new Exception("Payment amount mismatch. Expected: {$payment->amount}, Received: {$amount}.");
        }

        if (!empty($currency) && strtoupper($currency) !== strtoupper($payment->currency)) {
            throw new Exception("Payment currency mismatch. Expected: {$payment->currency}, Received: {$currency}.");
        }
    }

    public function recordStatusHistory(
        Payment $payment,
        ?string $previousStatus,
        string $newStatus,
        string $eventType,
        ?int $actorId = null,
        ?string $description = null,
        array $metadata = []
    ): void {
        PaymentStatusHistory::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'description' => $description,
            'metadata' => empty($metadata) ? null : $metadata,
        ]);
    }

    public function sanitizePayload(mixed $payload): mixed
    {
        if (!is_array($payload)) {
            return $payload;
        }

        $sensitive = ['secret', 'client_secret', 'api_key', 'webhook_secret', 'signature', 'cvv', 'cvc', 'password', 'access_token', 'authorization'];
        $out = [];

        foreach ($payload as $k => $v) {
            $lower = strtolower((string) $k);
            $redact = false;
            foreach ($sensitive as $kw) {
                if (str_contains($lower, $kw)) {
                    $redact = true;
                    break;
                }
            }
            if ($redact && (is_string($v) || is_numeric($v))) {
                $out[$k] = '***REDACTED***';
            } elseif (is_array($v)) {
                $out[$k] = $this->sanitizePayload($v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /**
     * Clear the cart scoped to the order's customer or guest session once payment is confirmed PAID.
     */
    public function clearOrderCart(Order $order): void
    {
        $cartService = app(CartService::class);
        if ($order->customer_id) {
            $userCart = Cart::where('user_id', $order->customer_id)->first();
            if ($userCart) {
                $cartService->clearCart($userCart);
            }
        }
        if ($order->guest_session_id) {
            $guestCart = Cart::where('session_id', $order->guest_session_id)->whereNull('user_id')->first();
            if ($guestCart) {
                $cartService->clearCart($guestCart);
            }
        }
    }
}
