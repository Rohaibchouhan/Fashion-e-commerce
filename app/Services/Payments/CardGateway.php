<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Exception;

class CardGateway implements PaymentGatewayInterface
{
    public function getCode(): string
    {
        return 'card_legacy';
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        throw new Exception('Legacy CardGateway is retired and disabled. Use StripeGateway via PaymentManager.');
    }

    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        return [
            'verified' => false,
            'message' => 'Legacy CardGateway is retired and disabled.',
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
            'message' => 'Legacy CardGateway is retired and disabled.',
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
        return [
            'success' => false,
            'refund_id' => null,
            'idempotency_key' => $idempotencyKey,
            'message' => 'Legacy CardGateway is retired and cannot process refunds.',
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        return [
            'success' => false,
            'message' => 'Legacy CardGateway is retired and disabled.',
        ];
    }
}
