<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentGatewayInterface;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentRefundService;
use App\Services\Payments\PaymentTransactionService;
use App\Services\Payments\PaymentWebhookService;

class PaymentService
{
    public function __construct(
        protected ?InventoryService $inventoryService = null,
        protected ?PaymentManager $paymentManager = null,
        protected ?PaymentTransactionService $transactionService = null,
        protected ?PaymentWebhookService $webhookService = null,
        protected ?PaymentRefundService $refundService = null,
    ) {
        $this->inventoryService = $inventoryService ?? app(InventoryService::class);
        $this->paymentManager = $paymentManager ?? app(PaymentManager::class);
        $this->transactionService = $transactionService ?? app(PaymentTransactionService::class);
        $this->webhookService = $webhookService ?? app(PaymentWebhookService::class);
        $this->refundService = $refundService ?? app(PaymentRefundService::class);
    }

    public function getGateway(string $method): PaymentGatewayInterface
    {
        return $this->paymentManager->gateway($method);
    }

    public function processOrderPayment(Order $order, array $paymentData): Payment
    {
        $method = (string) ($paymentData['type'] ?? $paymentData['method'] ?? $order->payment_method ?? 'stripe');

        return $this->transactionService->initiateOrderPayment($order, $method, $paymentData);
    }

    public function initiateOrderPayment(Order $order, string $providerOrMethod, array $paymentData = []): Payment
    {
        return $this->transactionService->initiateOrderPayment($order, $providerOrMethod, $paymentData);
    }

    public function verifyReturnAndCapture(Order $order, string $providerOrMethod, array $payload = []): Payment
    {
        return $this->transactionService->verifyReturnAndCapture($order, $providerOrMethod, $payload);
    }

    public function recordCodCollection(Payment $payment, string $collectionStatus, ?string $notes, User $actor): Payment
    {
        return $this->transactionService->recordCodCollection($payment, $collectionStatus, $notes, $actor);
    }

    public function handleWebhook(
        string $gatewayName,
        array $payload,
        ?string $signature = null,
        string $rawBody = '',
        array $headers = []
    ): array {
        return $this->webhookService->handle($gatewayName, $payload, $signature, $rawBody, $headers);
    }

    public function confirmPayment(
        Order $order,
        string $transactionId,
        ?string $method = null,
        ?array $gatewayResponse = null
    ): Payment {
        $payment = $order->latestPayment ?? Payment::create([
            'order_id' => $order->id,
            'payment_method' => $method ?? $order->payment_method ?? 'stripe',
            'provider' => $this->paymentManager->normalizeProviderCode($method ?? $order->payment_method ?? 'stripe'),
            'transaction_id' => $transactionId,
            'amount' => $order->total,
            'currency' => 'USD',
            'status' => \App\Enums\PaymentStatus::PENDING,
            'is_test' => str_starts_with($transactionId, 'TEST-'),
            'environment' => str_starts_with($transactionId, 'TEST-') ? 'test' : 'live',
        ]);

        return $this->transactionService->confirmPaymentPaid(
            $order,
            $payment,
            $transactionId,
            null,
            $gatewayResponse ?? ['transaction_id' => $transactionId]
        );
    }

    public function refundPayment(
        Payment $payment,
        float $amount,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        ?User $actor = null
    ): array {
        return $this->refundService->refundPayment($payment, $amount, $reason, $idempotencyKey, $actor);
    }

    public function retryRefund(\App\Models\Refund $refund, ?User $actor = null): \App\Models\Refund
    {
        return $this->refundService->retryRefund($refund, $actor);
    }
}
