<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Exception;
use Illuminate\Support\Str;

class TestGateway implements PaymentGatewayInterface
{
    public function getCode(): string
    {
        return 'test';
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        if (app()->environment('production')) {
            throw new Exception("Test payment gateway is strictly forbidden in production environments.");
        }

        if (!Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false))) {
            throw new Exception("Test payment gateway is currently disabled by store settings.");
        }

        $scenario = strtolower((string) ($paymentData['scenario'] ?? $paymentData['test_scenario'] ?? 'success'));

        return match ($scenario) {
            'failure', 'fail', 'decline' => [
                'status' => 'failed',
                'transaction_id' => 'TEST-FAIL-' . Str::upper(Str::random(10)),
                'message' => 'Sandbox test payment declined.',
                'is_test' => true,
                'scenario' => 'failure',
            ],
            'pending' => [
                'status' => 'pending',
                'transaction_id' => 'TEST-PENDING-' . Str::upper(Str::random(10)),
                'message' => 'Sandbox test payment initiated.',
                'is_test' => true,
                'scenario' => 'pending',
            ],
            default => [
                'status' => 'paid',
                'transaction_id' => 'TEST-SUCCESS-' . Str::upper(Str::random(10)),
                'message' => 'Sandbox test payment authorized and captured successfully.',
                'last4' => '9999',
                'card_brand' => 'TestSandbox',
                'is_test' => true,
                'scenario' => 'success',
            ],
        };
    }

    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        return [
            'verified' => false,
            'status' => 'pending',
            'message' => 'Test gateway does not support return URL verification.',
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
        if (app()->environment('production')) {
            return [
                'verified' => false,
                'message' => 'Test payment gateway webhooks are strictly forbidden in production.',
            ];
        }

        if (!Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false))) {
            return [
                'verified' => false,
                'message' => 'Test payment gateway is currently disabled by store settings.',
            ];
        }

        $secret = (string) config('services.test_payment.webhook_secret', '');
        if (empty($secret)) {
            return [
                'verified' => false,
                'message' => 'Test payment webhook secret is not configured. Webhook verification is disabled.',
            ];
        }

        if (empty($signature)) {
            return [
                'verified' => false,
                'message' => 'Missing test webhook signature header.',
            ];
        }

        $expectedSig = hash_hmac('sha256', $rawBody, $secret);
        if (!hash_equals($expectedSig, $signature)) {
            return [
                'verified' => false,
                'message' => 'Invalid test webhook signature.',
            ];
        }

        $txnId = $payload['transaction_id'] ?? $payload['id'] ?? null;
        if (empty($txnId) || !str_starts_with($txnId, 'TEST-')) {
            return [
                'verified' => false,
                'message' => 'Invalid or missing test transaction reference (must begin with TEST-).',
            ];
        }

        $status = strtolower((string) ($payload['status'] ?? ''));
        if ($status !== 'succeeded' && $status !== 'paid') {
            return [
                'verified' => false,
                'message' => "Test payment is not in captured status (current: {$status}).",
            ];
        }

        return [
            'verified' => true,
            'event_id' => $payload['event_id'] ?? $txnId,
            'event_type' => 'test.payment.succeeded',
            'outcome' => 'paid',
            'transaction_id' => $txnId,
            'amount' => isset($payload['amount']) ? (float) $payload['amount'] : (float) $payment->amount,
            'currency' => strtoupper((string) ($payload['currency'] ?? 'USD')),
            'status' => 'succeeded',
            'is_test' => true,
            'message' => 'Test sandbox payment cryptographically verified.',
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
        if (app()->environment('production')) {
            throw new Exception("Test payment gateway is strictly forbidden in production.");
        }

        $refundId = $idempotencyKey
            ? 'REF-TEST-' . strtoupper(substr(md5($idempotencyKey), 0, 10))
            : 'REF-TEST-' . Str::upper(Str::random(8));

        return [
            'success' => true,
            'refund_id' => $refundId,
            'idempotency_key' => $idempotencyKey,
            'message' => "Sandbox test refund of \${$amount} recorded successfully.",
            'is_test' => true,
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        return [
            'success' => !app()->environment('production'),
            'message' => app()->environment('production') ? 'Disabled in production' : 'Test gateway ready.',
        ];
    }
}
