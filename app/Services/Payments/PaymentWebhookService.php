<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PaymentWebhookService
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected PaymentTransactionService $transactionService
    ) {}

    /**
     * Handle an incoming webhook from a payment provider with strict signature verification,
     * event deduplication, amount/currency validation, and atomic order updates.
     */
    public function handle(
        string $providerOrMethod,
        array $payload,
        ?string $signature,
        string $rawBody,
        array $headers = []
    ): array {
        $providerCode = $this->paymentManager->normalizeProviderCode($providerOrMethod);
        $gateway = $this->paymentManager->gateway($providerCode);

        $payment = $this->resolvePayment($providerCode, $payload);
        if (!$payment) {
            throw new Exception("Order or payment record not found for {$providerCode} webhook.");
        }

        $order = $payment->order;
        if (!$order) {
            throw new Exception("Order not found for payment #{$payment->id}.");
        }

        $environment = $payment->environment ?? ($payment->is_test ? 'test' : 'live');
        $credentials = $this->paymentManager->getCredentials($providerCode, $environment);

        $verification = $gateway->verifyWebhook(
            $payment,
            $payload,
            $signature,
            $rawBody,
            $headers,
            $credentials,
            $environment
        );

        $eventId = $verification['event_id']
            ?? $payload['id']
            ?? ($providerCode . '_' . hash('sha256', $rawBody));
        $eventType = $verification['event_type']
            ?? $payload['type']
            ?? $payload['event_type']
            ?? 'unknown';

        if (empty($verification['verified'])) {
            $this->logWebhookEvent(
                $providerCode,
                $eventId,
                $eventType,
                $environment,
                $payment,
                $order,
                false,
                'failed',
                $verification['message'] ?? 'Signature verification failed.',
                $payload
            );

            return [
                'success' => false,
                'message' => $verification['message'] ?? 'Webhook verification failed.',
            ];
        }

        // Strict duplicate webhook event prevention using unique (provider, event_id)
        try {
            $webhookEvent = PaymentWebhookEvent::create([
                'provider' => $providerCode,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'environment' => $environment,
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'signature_valid' => true,
                'status' => 'received',
                'payload' => $this->transactionService->sanitizePayload($payload),
            ]);
        } catch (QueryException $e) {
            return [
                'success' => true,
                'message' => 'Duplicate webhook event ignored (already processed).',
                'duplicate' => true,
            ];
        }

        $outcome = $verification['outcome'] ?? 'paid';

        try {
            if ($outcome === 'failed' || $outcome === 'cancelled' || $outcome === 'expired') {
                $targetStatus = $outcome === 'cancelled' ? PaymentStatus::CANCELLED : PaymentStatus::FAILED;
                $this->transactionService->markPaymentFailedOrCancelled(
                    $payment,
                    $targetStatus,
                    $verification['message'] ?? "Payment {$outcome} via webhook ({$eventType}).",
                    $payload,
                    "webhook_{$outcome}"
                );

                $webhookEvent->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);

                return [
                    'success' => true,
                    'message' => "Webhook processed: payment marked {$targetStatus->value}.",
                ];
            }

            if ($outcome === 'ignored') {
                $webhookEvent->update([
                    'status' => 'ignored',
                    'processed_at' => now(),
                ]);

                return [
                    'success' => true,
                    'message' => $verification['message'] ?? 'Webhook event acknowledged and ignored.',
                ];
            }

            // Validate amount & currency against order/payment
            $this->transactionService->validateAmountAndCurrency(
                $payment,
                $verification['amount'] ?? null,
                $verification['currency'] ?? null
            );

            $txnId = $verification['transaction_id'] ?? $payment->transaction_id;
            if (empty($txnId)) {
                throw new Exception("Missing transaction reference in verified webhook payload.");
            }

            $this->transactionService->confirmPaymentPaid(
                $order,
                $payment,
                $txnId,
                $verification['provider_payment_id'] ?? null,
                $payload,
                'webhook'
            );

            $webhookEvent->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            return [
                'success' => true,
                'message' => 'Payment verified and confirmed successfully.',
            ];
        } catch (Exception $e) {
            $webhookEvent->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'processed_at' => now(),
            ]);

            throw $e;
        }
    }

    protected function resolvePayment(string $providerCode, array $payload): ?Payment
    {
        $object = $payload['data']['object'] ?? $payload['resource'] ?? $payload;

        $paymentId = $payload['payment_id']
            ?? $object['metadata']['payment_id']
            ?? null;
        if ($paymentId) {
            $p = Payment::find($paymentId);
            if ($p) {
                return $p;
            }
        }

        $checkoutId = $object['id']
            ?? $object['supplementary_data']['related_ids']['order_id']
            ?? null;
        if ($checkoutId) {
            $p = Payment::where('provider_checkout_id', $checkoutId)
                ->orWhere('provider_payment_id', $checkoutId)
                ->orWhere('transaction_id', $checkoutId)
                ->first();
            if ($p) {
                return $p;
            }
        }

        $orderId = $payload['order_id']
            ?? $object['metadata']['order_id']
            ?? null;
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                return $order->payments()->where('provider', $providerCode)->latest()->first() ?? $order->latestPayment;
            }
        }

        $orderNumber = $payload['order_number']
            ?? $object['metadata']['order_number']
            ?? $object['client_reference_id']
            ?? $object['custom_id']
            ?? ($object['purchase_units'][0]['custom_id'] ?? null)
            ?? ($object['purchase_units'][0]['reference_id'] ?? null)
            ?? null;

        if ($orderNumber) {
            $order = Order::where('order_number', $orderNumber)->first();
            if ($order) {
                return $order->payments()->where('provider', $providerCode)->latest()->first() ?? $order->latestPayment;
            }
        }

        return null;
    }

    protected function logWebhookEvent(
        string $provider,
        string $eventId,
        string $eventType,
        string $environment,
        ?Payment $payment,
        ?Order $order,
        bool $signatureValid,
        string $status,
        ?string $errorMessage,
        array $payload
    ): void {
        try {
            PaymentWebhookEvent::firstOrCreate(
                ['provider' => $provider, 'event_id' => $eventId],
                [
                    'event_type' => $eventType,
                    'environment' => $environment,
                    'payment_id' => $payment?->id,
                    'order_id' => $order?->id,
                    'signature_valid' => $signatureValid,
                    'status' => $status,
                    'error_message' => $errorMessage,
                    'payload' => $this->transactionService->sanitizePayload($payload),
                    'processed_at' => now(),
                ]
            );
        } catch (Exception $e) {
            // Non-fatal logging failure
        }
    }
}
