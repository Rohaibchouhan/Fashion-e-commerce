<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundAttempt;
use Exception;
use Illuminate\Support\Facades\Http;

class StripeGateway implements PaymentGatewayInterface, RefundLookupInterface
{
    protected const API_BASE = 'https://api.stripe.com/v1';

    public function getCode(): string
    {
        return 'stripe';
    }

    protected function assertValidKeyForEnvironment(string $secretKey, string $environment): void
    {
        if (empty($secretKey)) {
            throw new Exception("Stripe {$environment} secret key is not configured.");
        }

        $isTestKey = str_starts_with($secretKey, 'sk_test_') || str_starts_with($secretKey, 'rk_test_');
        $isLiveKey = str_starts_with($secretKey, 'sk_live_') || str_starts_with($secretKey, 'rk_live_');

        if ($environment === 'live' && $isTestKey) {
            throw new Exception("Cannot use a Stripe test key in Live Mode.");
        }

        if ($environment === 'test' && $isLiveKey) {
            throw new Exception("Cannot use a Stripe live key in Test Mode.");
        }
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        $environment = $context['environment'] ?? 'test';
        $credentials = $context['credentials'] ?? [];
        $secretKey = (string) ($credentials['secret_key'] ?? '');
        $this->assertValidKeyForEnvironment($secretKey, $environment);

        /** @var Payment|null $payment */
        $payment = $context['payment'] ?? null;
        $returnUrl = (string) ($context['return_url'] ?? '');
        $cancelUrl = (string) ($context['cancel_url'] ?? '');
        $idempotencyKey = (string) ($context['idempotency_key'] ?? ('stripe_' . $order->order_number));

        $separator = str_contains($returnUrl, '?') ? '&' : '?';
        $successUrl = $returnUrl . $separator . 'session_id={CHECKOUT_SESSION_ID}';

        $amountCents = (int) round(((float) $order->total) * 100);
        if ($amountCents <= 0) {
            throw new Exception("Order total must be greater than zero for Stripe Checkout.");
        }

        $currency = strtolower((string) ($payment?->currency ?? 'usd'));

        $payload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => $order->order_number,
            'customer_email' => $order->customer?->email,
            'line_items[0][price_data][currency]' => $currency,
            'line_items[0][price_data][product_data][name]' => "WearDay Order #{$order->order_number}",
            'line_items[0][price_data][unit_amount]' => $amountCents,
            'line_items[0][quantity]' => 1,
            'metadata[order_id]' => (string) $order->id,
            'metadata[order_number]' => $order->order_number,
            'metadata[payment_id]' => (string) ($payment?->id ?? ''),
            'metadata[environment]' => $environment,
            'payment_intent_data[metadata][order_id]' => (string) $order->id,
            'payment_intent_data[metadata][order_number]' => $order->order_number,
            'payment_intent_data[metadata][payment_id]' => (string) ($payment?->id ?? ''),
            'payment_intent_data[metadata][environment]' => $environment,
        ];

        $response = Http::withToken($secretKey)
            ->asForm()
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->timeout(20)
            ->post(self::API_BASE . '/checkout/sessions', array_filter($payload, fn ($v) => $v !== null && $v !== ''));

        $data = $response->json();
        if (!$response->successful() || empty($data['id'])) {
            $errMsg = $data['error']['message'] ?? 'Failed to create Stripe Checkout session.';
            throw new Exception("Stripe error: {$errMsg}");
        }

        return [
            'status' => 'pending',
            'provider' => 'stripe',
            'environment' => $environment,
            'is_test' => $environment === 'test',
            'transaction_id' => $data['id'],
            'provider_checkout_id' => $data['id'],
            'provider_payment_id' => is_string($data['payment_intent'] ?? null) ? $data['payment_intent'] : null,
            'checkout_url' => $data['url'] ?? null,
            'requires_redirect' => true,
            'message' => 'Stripe Checkout session created. Redirecting customer to Stripe.',
        ];
    }

    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        $secretKey = (string) ($credentials['secret_key'] ?? '');
        $this->assertValidKeyForEnvironment($secretKey, $environment);

        $sessionId = $payload['session_id'] ?? $payment->provider_checkout_id ?? $payment->transaction_id;
        if (empty($sessionId)) {
            return [
                'verified' => false,
                'status' => 'failed',
                'message' => 'Missing Stripe Checkout session ID.',
            ];
        }

        $response = Http::withToken($secretKey)
            ->timeout(20)
            ->get(self::API_BASE . "/checkout/sessions/{$sessionId}", [
                'expand' => ['payment_intent'],
            ]);

        $session = $response->json();
        if (!$response->successful() || empty($session['id'])) {
            return [
                'verified' => false,
                'status' => 'failed',
                'message' => $session['error']['message'] ?? 'Unable to verify Stripe Checkout session.',
                'raw' => is_array($session) ? $session : [],
            ];
        }

        $paymentStatus = strtolower((string) ($session['payment_status'] ?? ''));
        $sessionStatus = strtolower((string) ($session['status'] ?? ''));

        if ($sessionStatus === 'expired') {
            return [
                'verified' => false,
                'status' => 'cancelled',
                'message' => 'Stripe Checkout session expired.',
                'raw' => $session,
            ];
        }

        if ($paymentStatus !== 'paid') {
            return [
                'verified' => false,
                'status' => 'pending',
                'message' => "Stripe session is not yet paid (payment_status: {$paymentStatus}).",
                'raw' => $session,
            ];
        }

        $paymentIntent = $session['payment_intent'] ?? null;
        $piId = is_array($paymentIntent) ? ($paymentIntent['id'] ?? null) : (is_string($paymentIntent) ? $paymentIntent : $session['id']);
        $amount = isset($session['amount_total']) ? round(((float) $session['amount_total']) / 100, 2) : null;
        $currency = strtoupper((string) ($session['currency'] ?? 'USD'));

        return [
            'verified' => true,
            'status' => 'paid',
            'transaction_id' => $piId,
            'provider_payment_id' => $piId,
            'amount' => $amount,
            'currency' => $currency,
            'message' => 'Stripe Checkout session verified as paid.',
            'raw' => $session,
        ];
    }

    public function verifyWebhook(
        Payment $payment,
        array $payload,
        ?string $signature,
        string $rawBody,
        array $headers = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        $secret = (string) ($credentials['webhook_secret'] ?? config('services.stripe.webhook_secret') ?? '');
        if (empty($secret)) {
            return [
                'verified' => false,
                'message' => "Stripe {$environment} webhook secret is not configured.",
            ];
        }

        if (empty($signature)) {
            return [
                'verified' => false,
                'message' => 'Missing Stripe-Signature header.',
            ];
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signature) as $item) {
            $parts = explode('=', trim($item), 2);
            if (count($parts) === 2) {
                if (trim($parts[0]) === 't') {
                    $timestamp = (int) trim($parts[1]);
                } elseif (trim($parts[0]) === 'v1') {
                    $signatures[] = trim($parts[1]);
                }
            }
        }

        if (!$timestamp || empty($signatures)) {
            return [
                'verified' => false,
                'message' => 'Malformed Stripe-Signature header.',
            ];
        }

        if (abs(time() - $timestamp) > 300) {
            return [
                'verified' => false,
                'message' => 'Stripe webhook timestamp tolerance exceeded (replay protection).',
            ];
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
        $matched = false;
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            return [
                'verified' => false,
                'message' => 'Stripe webhook signature verification failed.',
            ];
        }

        $event = json_decode($rawBody, true) ?: $payload;
        $eventId = $event['id'] ?? null;
        $eventType = (string) ($event['type'] ?? '');
        $obj = $event['data']['object'] ?? $event;

        $isLiveMode = (bool) ($event['livemode'] ?? ($environment === 'live'));
        if ($environment === 'live' && $isLiveMode === false) {
            return [
                'verified' => false,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'message' => 'Rejected Stripe test-mode webhook for a live payment.',
            ];
        }

        if (in_array($eventType, ['checkout.session.async_payment_failed', 'payment_intent.payment_failed'], true)) {
            $errMsg = $obj['last_payment_error']['message'] ?? 'Stripe payment failed.';
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'failed',
                'is_test' => !$isLiveMode,
                'message' => $errMsg,
            ];
        }

        if (in_array($eventType, ['checkout.session.expired', 'payment_intent.canceled'], true)) {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'cancelled',
                'is_test' => !$isLiveMode,
                'message' => "Stripe checkout/payment {$eventType}.",
            ];
        }

        // Paid events
        $isPaidEvent = in_array($eventType, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'payment_intent.succeeded',
        ], true);

        if (!$isPaidEvent && $eventType !== '') {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'ignored',
                'is_test' => !$isLiveMode,
                'message' => "Unhandled Stripe event type '{$eventType}' ignored.",
            ];
        }

        if ($eventType === 'checkout.session.completed' && strtolower((string) ($obj['payment_status'] ?? '')) !== 'paid') {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'ignored',
                'is_test' => !$isLiveMode,
                'message' => 'Checkout session completed but payment_status is not paid yet (awaiting async payment).',
            ];
        }

        $txnId = $obj['payment_intent'] ?? $obj['id'] ?? null;
        if (is_array($txnId)) {
            $txnId = $txnId['id'] ?? null;
        }

        $amount = null;
        if (isset($obj['amount_total'])) {
            $amount = round(((float) $obj['amount_total']) / 100, 2);
        } elseif (isset($obj['amount_received'])) {
            $amount = round(((float) $obj['amount_received']) / 100, 2);
        } elseif (isset($obj['amount']) && is_numeric($obj['amount'])) {
            $amount = round(((float) $obj['amount']) / 100, 2);
        }

        $currency = strtoupper((string) ($obj['currency'] ?? 'USD'));

        return [
            'verified' => true,
            'event_id' => $eventId,
            'event_type' => $eventType,
            'outcome' => 'paid',
            'transaction_id' => $txnId,
            'provider_checkout_id' => ($obj['object'] ?? '') === 'checkout.session' ? ($obj['id'] ?? null) : null,
            'provider_payment_id' => $txnId,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'succeeded',
            'is_test' => !$isLiveMode,
            'message' => 'Stripe webhook verified successfully.',
        ];
    }

    public function processRefund(
        Payment $payment,
        float $amount,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        array $credentials = [],
        string $environment = 'test'
    ): array {
        $secretKey = (string) ($credentials['secret_key'] ?? '');
        $this->assertValidKeyForEnvironment($secretKey, $environment);

        $paymentIntentId = $payment->provider_payment_id;
        if (empty($paymentIntentId) && str_starts_with((string) $payment->transaction_id, 'pi_')) {
            $paymentIntentId = $payment->transaction_id;
        }

        if (empty($paymentIntentId)) {
            throw new Exception("Cannot refund Stripe payment #{$payment->id}: missing PaymentIntent reference.");
        }

        $params = [
            'payment_intent' => $paymentIntentId,
            'amount' => (int) round($amount * 100),
            'reason' => 'requested_by_customer',
        ];
        if ($idempotencyKey) {
            $params['metadata[idempotency_key]'] = substr($idempotencyKey, 0, 120);
        }
        if ($reason) {
            $params['metadata[reason]'] = substr($reason, 0, 450);
        }

        $req = Http::withToken($secretKey)->asForm()->timeout(20);
        if ($idempotencyKey) {
            $req = $req->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        $response = $req->post(self::API_BASE . '/refunds', $params);
        $data = $response->json();

        if (!$response->successful() || empty($data['id'])) {
            $err = $data['error']['message'] ?? 'Stripe refund request failed.';
            return [
                'success' => false,
                'message' => $err,
                'raw' => is_array($data) ? $data : [],
            ];
        }

        return [
            'success' => true,
            'refund_id' => $data['id'],
            'idempotency_key' => $idempotencyKey,
            'message' => "Stripe refund {$data['id']} for \${$amount} processed.",
            'raw' => $data,
        ];
    }

    public function lookupRefund(
        Payment $payment,
        RefundAttempt $attempt,
        array $credentials = [],
        string $environment = 'test'
    ): array {
        $secretKey = (string) ($credentials['secret_key'] ?? '');
        $this->assertValidKeyForEnvironment($secretKey, $environment);

        $refund = null;
        if (!empty($attempt->provider_refund_id)) {
            $res = Http::withToken($secretKey)->timeout(20)->get(self::API_BASE . "/refunds/{$attempt->provider_refund_id}");
            if ($res->successful() && !empty($res->json('id'))) {
                $refund = $res->json();
            }
        } elseif (!empty($payment->provider_payment_id) || !empty($payment->transaction_id)) {
            $pi = $payment->provider_payment_id ?? $payment->transaction_id;
            $res = Http::withToken($secretKey)->timeout(20)->get(self::API_BASE . '/refunds', [
                'payment_intent' => $pi,
                'limit' => 20,
            ]);
            if ($res->successful()) {
                foreach ($res->json('data') ?? [] as $candidate) {
                    if (($candidate['metadata']['idempotency_key'] ?? null) === $attempt->idempotency_key) {
                        $refund = $candidate;
                        break;
                    }
                }
            }
        }

        if (!$refund) {
            return [
                'supported' => true,
                'status' => 'unknown',
                'message' => 'No matching Stripe refund record found yet.',
            ];
        }

        $stripeStatus = strtolower((string) ($refund['status'] ?? ''));
        $mapped = match ($stripeStatus) {
            'succeeded' => 'succeeded',
            'failed', 'canceled' => 'failed',
            'pending', 'requires_action' => 'pending',
            default => 'unknown',
        };

        return [
            'supported' => true,
            'status' => $mapped,
            'provider_refund_id' => $refund['id'] ?? null,
            'message' => "Stripe refund {$refund['id']} status is {$stripeStatus}.",
            'raw' => $refund,
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        $secretKey = (string) ($credentials['secret_key'] ?? '');
        try {
            $this->assertValidKeyForEnvironment($secretKey, $environment);

            $response = Http::withToken($secretKey)
                ->timeout(15)
                ->get(self::API_BASE . '/balance');

            $data = $response->json();
            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => $data['error']['message'] ?? 'Stripe API rejected credentials.',
                ];
            }

            $livemode = (bool) ($data['livemode'] ?? ($environment === 'live'));
            if ($environment === 'live' && !$livemode) {
                return ['success' => false, 'message' => 'Credentials returned test livemode=false while verifying Live mode.'];
            }
            if ($environment === 'test' && $livemode) {
                return ['success' => false, 'message' => 'Credentials returned livemode=true while verifying Test mode.'];
            }

            return [
                'success' => true,
                'message' => "Stripe {$environment} credentials verified successfully.",
                'details' => ['livemode' => $livemode],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
