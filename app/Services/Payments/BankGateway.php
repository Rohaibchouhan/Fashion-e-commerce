<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use Exception;

/**
 * Manual / offline Bank Transfer gateway.
 * Never invents bank details and never marks an order paid automatically.
 */
class BankGateway implements PaymentGatewayInterface
{
    public function getCode(): string
    {
        return 'bank';
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        $provider = PaymentProvider::where('code', 'bank')->first();
        $bankDetails = $provider?->public_config['bank_details'] ?? null;

        if (
            !$provider ||
            !$provider->is_enabled ||
            empty($bankDetails['bank_name']) ||
            empty($bankDetails['account_title']) ||
            empty($bankDetails['account_number_or_iban'])
        ) {
            throw new Exception('Manual bank transfer is currently unavailable because bank account details are not configured.');
        }

        $environment = $context['environment'] ?? 'test';
        $reference = 'BT-' . $order->order_number;

        return [
            'status' => 'pending',
            'provider' => 'bank',
            'environment' => $environment,
            'is_test' => $environment === 'test',
            'transaction_id' => $reference,
            'requires_redirect' => false,
            'bank_reference' => $reference,
            'message' => 'Manual bank transfer selected. Order remains pending until transfer proof is verified by an administrator.',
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
            'message' => 'Manual bank transfers are verified by store administrators after funds arrive.',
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
            'message' => 'Manual bank transfer does not accept automated webhooks.',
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
            'success' => true,
            'refund_id' => $idempotencyKey ?: ('BANK_REF_' . $payment->id . '_' . time()),
            'message' => "Manual bank transfer refund of \${$amount} recorded for manual remittance.",
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        return [
            'success' => true,
            'message' => 'Manual bank transfer does not require external API credentials.',
        ];
    }
}
