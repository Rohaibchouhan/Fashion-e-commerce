<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGatewayInterface
{
    public function getCode(): string;

    /**
     * Initiate a payment with the provider.
     *
     * @param  array<string, mixed>  $paymentData
     * @param  array<string, mixed>  $context  Contains environment, credentials, payment, return_url, cancel_url, idempotency_key
     * @return array<string, mixed>
     */
    public function initiatePayment(Order $order, array $paymentData, array $context = []): array;

    /**
     * Server-side capture or verification after customer returns from provider checkout.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $credentials
     * @return array{verified: bool, status?: string, transaction_id?: ?string, provider_payment_id?: ?string, amount?: ?float, currency?: ?string, message: string, raw?: array}
     */
    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array;

    /**
     * Authoritatively verify gateway webhook payload and cryptographic signature.
     *
     * @param  array<string, mixed>  $headers
     * @param  array<string, mixed>  $credentials
     * @return array{verified: bool, event_id?: ?string, event_type?: ?string, outcome?: string, transaction_id?: ?string, provider_checkout_id?: ?string, provider_payment_id?: ?string, amount?: ?float, currency?: ?string, status?: string, is_test?: bool, message: string}
     */
    public function verifyWebhook(
        Payment $payment,
        array $payload,
        ?string $signature,
        string $rawBody,
        array $headers = [],
        array $credentials = [],
        string $environment = 'test'
    ): array;

    /**
     * Process a full or partial refund via the provider API.
     *
     * @param  array<string, mixed>  $credentials
     * @return array{success: bool, refund_id?: ?string, idempotency_key?: ?string, message: string, raw?: array}
     */
    public function processRefund(
        Payment $payment,
        float $amount,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        array $credentials = [],
        string $environment = 'test'
    ): array;

    /**
     * Verify provider credentials & connectivity for a given environment ('test' or 'live').
     *
     * @param  array<string, mixed>  $credentials
     * @return array{success: bool, message: string, details?: array}
     */
    public function verifyCredentials(array $credentials, string $environment): array;
}
