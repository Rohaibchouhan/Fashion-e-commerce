<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Exception;

class BankTransferGateway implements PaymentGatewayInterface
{
    public function getCode(): string
    {
        return 'bank_transfer_legacy';
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        throw new Exception('Legacy BankTransferGateway is retired and disabled. Use BankGateway via PaymentManager.');
    }

    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        return [
            'verified' => false,
            'message' => 'Legacy BankTransferGateway is retired and disabled.',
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
            'message' => 'Legacy BankTransferGateway is retired and disabled.',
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
            'message' => 'Legacy BankTransferGateway is retired and cannot process refunds.',
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        return [
            'success' => false,
            'message' => 'Legacy BankTransferGateway is retired and disabled.',
        ];
    }
}
