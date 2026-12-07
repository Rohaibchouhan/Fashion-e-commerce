<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Str;

class CodGateway implements PaymentGatewayInterface
{
    public function getCode(): string
    {
        return 'cod';
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        $environment = $context['environment'] ?? 'test';

        return [
            'status' => 'pending',
            'provider' => 'cod',
            'environment' => $environment,
            'is_test' => $environment === 'test',
            'transaction_id' => 'COD-' . Str::upper(Str::random(10)),
            'requires_redirect' => false,
            'checkout_url' => null,
            'message' => 'Cash on Delivery selected. Payment remains unpaid until collected upon delivery.',
        ];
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
            'message' => 'Cash on Delivery payments cannot be captured via customer return URLs.',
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
        return [
            'verified' => false,
            'message' => 'Cash on Delivery (COD) payments cannot be confirmed via public webhooks. Collection must be recorded by an authorized administrator.',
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
        $refundId = $idempotencyKey
            ? 'REF-COD-' . strtoupper(substr(md5($idempotencyKey), 0, 10))
            : 'REF-COD-' . Str::upper(Str::random(8));

        return [
            'success' => true,
            'refund_id' => $refundId,
            'idempotency_key' => $idempotencyKey,
            'message' => "COD manual payout refund of \${$amount} recorded.",
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        return [
            'success' => true,
            'message' => 'Cash on Delivery is a native payment method and requires no external credentials.',
        ];
    }
}
