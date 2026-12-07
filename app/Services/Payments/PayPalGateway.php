<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundAttempt;
use Exception;
use Illuminate\Support\Facades\Http;

class PayPalGateway implements PaymentGatewayInterface, RefundLookupInterface
{
    public function getCode(): string
    {
        return 'paypal';
    }

    protected function baseUrl(string $environment): string
    {
        return $environment === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    protected function getAccessToken(array $credentials, string $environment): string
    {
        $clientId = (string) ($credentials['client_id'] ?? '');
        $clientSecret = (string) ($credentials['client_secret'] ?? '');

        if (empty($clientId) || empty($clientSecret)) {
            throw new Exception("PayPal {$environment} client ID and client secret are not configured.");
        }

        $response = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->timeout(20)
            ->post($this->baseUrl($environment) . '/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        $data = $response->json();
        if (!$response->successful() || empty($data['access_token'])) {
            $err = $data['error_description'] ?? $data['error'] ?? 'Failed to authenticate with PayPal.';
            throw new Exception("PayPal authentication error: {$err}");
        }

        return (string) $data['access_token'];
    }

    public function initiatePayment(Order $order, array $paymentData, array $context = []): array
    {
        $environment = $context['environment'] ?? 'test';
        $credentials = $context['credentials'] ?? [];
        /** @var Payment|null $payment */
        $payment = $context['payment'] ?? null;
        $returnUrl = (string) ($context['return_url'] ?? '');
        $cancelUrl = (string) ($context['cancel_url'] ?? '');
        $idempotencyKey = (string) ($context['idempotency_key'] ?? ('pp_' . $order->order_number));

        $token = $this->getAccessToken($credentials, $environment);
        $currency = strtoupper((string) ($payment?->currency ?? 'USD'));
        $amountValue = number_format((float) $order->total, 2, '.', '');

        $body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $order->order_number,
                    'custom_id' => $order->order_number,
                    'description' => "WearDay Order #{$order->order_number}",
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => $amountValue,
                    ],
                ],
            ],
            'application_context' => [
                'brand_name' => 'WearDay',
                'landing_page' => 'LOGIN',
                'user_action' => 'PAY_NOW',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ],
        ];

        $response = Http::withToken($token)
            ->withHeaders(['PayPal-Request-Id' => $idempotencyKey])
            ->timeout(20)
            ->post($this->baseUrl($environment) . '/v2/checkout/orders', $body);

        $data = $response->json();
        if (!$response->successful() || empty($data['id'])) {
            $err = $data['message'] ?? ($data['details'][0]['description'] ?? 'Failed to create PayPal order.');
            throw new Exception("PayPal error: {$err}");
        }

        $approveUrl = null;
        foreach ($data['links'] ?? [] as $link) {
            if (($link['rel'] ?? '') === 'approve') {
                $approveUrl = $link['href'] ?? null;
                break;
            }
        }

        return [
            'status' => 'pending',
            'provider' => 'paypal',
            'environment' => $environment,
            'is_test' => $environment === 'test',
            'transaction_id' => $data['id'],
            'provider_checkout_id' => $data['id'],
            'checkout_url' => $approveUrl,
            'requires_redirect' => true,
            'message' => 'PayPal order created. Redirecting customer to PayPal for approval.',
        ];
    }

    public function captureOrVerifyReturn(
        Payment $payment,
        array $payload = [],
        array $credentials = [],
        string $environment = 'test'
    ): array {
        $paypalOrderId = $payload['token']
            ?? $payload['paypal_order_id']
            ?? $payment->provider_checkout_id
            ?? $payment->transaction_id;

        if (empty($paypalOrderId)) {
            return [
                'verified' => false,
                'status' => 'failed',
                'message' => 'Missing PayPal order token.',
            ];
        }

        $token = $this->getAccessToken($credentials, $environment);

        $response = Http::withToken($token)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'PayPal-Request-Id' => 'cap_' . $paypalOrderId,
            ])
            ->timeout(20)
            ->post($this->baseUrl($environment) . "/v2/checkout/orders/{$paypalOrderId}/capture", (object) []);

        $data = $response->json();

        // If already captured, inspect order status
        if ($response->status() === 422 && (($data['details'][0]['issue'] ?? '') === 'ORDER_ALREADY_CAPTURED')) {
            $getRes = Http::withToken($token)
                ->timeout(20)
                ->get($this->baseUrl($environment) . "/v2/checkout/orders/{$paypalOrderId}");
            $data = $getRes->json();
        } elseif (!$response->successful()) {
            return [
                'verified' => false,
                'status' => 'failed',
                'message' => $data['message'] ?? ($data['details'][0]['description'] ?? 'PayPal order capture failed.'),
                'raw' => is_array($data) ? $data : [],
            ];
        }

        $status = strtoupper((string) ($data['status'] ?? ''));
        if ($status !== 'COMPLETED') {
            return [
                'verified' => false,
                'status' => $status === 'VOIDED' ? 'cancelled' : 'failed',
                'message' => "PayPal order status is '{$status}', expected COMPLETED.",
                'raw' => is_array($data) ? $data : [],
            ];
        }

        $capture = $data['purchase_units'][0]['payments']['captures'][0] ?? null;
        $captureId = $capture['id'] ?? $paypalOrderId;
        $amount = isset($capture['amount']['value']) ? (float) $capture['amount']['value'] : null;
        $currency = strtoupper((string) ($capture['amount']['currency_code'] ?? 'USD'));

        return [
            'verified' => true,
            'status' => 'paid',
            'transaction_id' => $captureId,
            'provider_payment_id' => $captureId,
            'amount' => $amount,
            'currency' => $currency,
            'message' => 'PayPal payment captured and verified successfully.',
            'raw' => $data,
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
        $webhookId = (string) ($credentials['webhook_id'] ?? config('services.paypal.webhook_id') ?? '');
        if (empty($webhookId)) {
            return [
                'verified' => false,
                'message' => "PayPal {$environment} webhook ID is not configured.",
            ];
        }

        // Normalize header lookup case-insensitively
        $h = [];
        foreach ($headers as $k => $v) {
            $h[strtolower((string) $k)] = is_array($v) ? ($v[0] ?? '') : (string) $v;
        }

        $transmissionId = $h['paypal-transmission-id'] ?? '';
        $transmissionTime = $h['paypal-transmission-time'] ?? '';
        $certUrl = $h['paypal-cert-url'] ?? '';
        $authAlgo = $h['paypal-auth-algo'] ?? '';
        $transmissionSig = $h['paypal-transmission-sig'] ?? ($signature ?? '');

        if (!$transmissionId || !$transmissionTime || !$certUrl || !$authAlgo || !$transmissionSig) {
            return [
                'verified' => false,
                'message' => 'Missing required PayPal webhook verification headers.',
            ];
        }

        try {
            $token = $this->getAccessToken($credentials, $environment);
        } catch (Exception $e) {
            return [
                'verified' => false,
                'message' => $e->getMessage(),
            ];
        }

        $event = json_decode($rawBody, true) ?: $payload;

        $verifyResponse = Http::withToken($token)
            ->timeout(20)
            ->post($this->baseUrl($environment) . '/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $authAlgo,
                'cert_url' => $certUrl,
                'transmission_id' => $transmissionId,
                'transmission_sig' => $transmissionSig,
                'transmission_time' => $transmissionTime,
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ]);

        $verifyData = $verifyResponse->json();
        if (!$verifyResponse->successful() || strtoupper((string) ($verifyData['verification_status'] ?? '')) !== 'SUCCESS') {
            return [
                'verified' => false,
                'event_id' => $event['id'] ?? null,
                'event_type' => $event['event_type'] ?? null,
                'message' => 'PayPal webhook cryptographic signature verification failed.',
            ];
        }

        $eventId = $event['id'] ?? null;
        $eventType = strtoupper((string) ($event['event_type'] ?? ''));
        $resource = $event['resource'] ?? [];

        if (in_array($eventType, ['PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED'], true)) {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'failed',
                'is_test' => $environment === 'test',
                'message' => "PayPal capture failed ({$eventType}).",
            ];
        }

        if ($eventType === 'CHECKOUT.ORDER.VOIDED') {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'cancelled',
                'is_test' => $environment === 'test',
                'message' => 'PayPal order voided/cancelled.',
            ];
        }

        if ($eventType !== 'PAYMENT.CAPTURE.COMPLETED') {
            return [
                'verified' => true,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'outcome' => 'ignored',
                'is_test' => $environment === 'test',
                'message' => "PayPal webhook event '{$eventType}' acknowledged.",
            ];
        }

        $captureId = $resource['id'] ?? null;
        $amount = isset($resource['amount']['value']) ? (float) $resource['amount']['value'] : null;
        $currency = strtoupper((string) ($resource['amount']['currency_code'] ?? 'USD'));

        return [
            'verified' => true,
            'event_id' => $eventId,
            'event_type' => $eventType,
            'outcome' => 'paid',
            'transaction_id' => $captureId,
            'provider_payment_id' => $captureId,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'completed',
            'is_test' => $environment === 'test',
            'message' => 'PayPal webhook verified successfully.',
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
        $captureId = $payment->provider_payment_id ?? $payment->transaction_id;
        if (empty($captureId)) {
            throw new Exception("Cannot refund PayPal payment #{$payment->id}: missing capture ID.");
        }

        $token = $this->getAccessToken($credentials, $environment);

        $req = Http::withToken($token)->timeout(20);
        if ($idempotencyKey) {
            $req = $req->withHeaders(['PayPal-Request-Id' => $idempotencyKey]);
        }

        $response = $req->post($this->baseUrl($environment) . "/v2/payments/captures/{$captureId}/refund", [
            'amount' => [
                'value' => number_format($amount, 2, '.', ''),
                'currency_code' => strtoupper($payment->currency ?: 'USD'),
            ],
            'note_to_payer' => $reason ? substr($reason, 0, 255) : 'WearDay Refund',
        ]);

        $data = $response->json();
        if (!$response->successful() || empty($data['id'])) {
            return [
                'success' => false,
                'message' => $data['message'] ?? ($data['details'][0]['description'] ?? 'PayPal refund failed.'),
                'raw' => is_array($data) ? $data : [],
            ];
        }

        return [
            'success' => true,
            'refund_id' => $data['id'],
            'idempotency_key' => $idempotencyKey,
            'message' => "PayPal refund {$data['id']} for \${$amount} processed.",
            'raw' => $data,
        ];
    }

    public function lookupRefund(
        Payment $payment,
        RefundAttempt $attempt,
        array $credentials = [],
        string $environment = 'test'
    ): array {
        if (empty($attempt->provider_refund_id)) {
            return [
                'supported' => false,
                'status' => 'unknown',
                'message' => 'PayPal refund ID missing; manual verification in PayPal Dashboard required.',
            ];
        }

        $token = $this->getAccessToken($credentials, $environment);
        $res = Http::withToken($token)
            ->timeout(20)
            ->get($this->baseUrl($environment) . "/v2/payments/refunds/{$attempt->provider_refund_id}");

        $data = $res->json();
        if (!$res->successful() || empty($data['id'])) {
            return [
                'supported' => true,
                'status' => 'unknown',
                'message' => $data['message'] ?? 'Unable to retrieve PayPal refund status.',
                'raw' => is_array($data) ? $data : [],
            ];
        }

        $ppStatus = strtoupper((string) ($data['status'] ?? ''));
        $mapped = match ($ppStatus) {
            'COMPLETED' => 'succeeded',
            'FAILED', 'CANCELLED' => 'failed',
            'PENDING' => 'pending',
            default => 'unknown',
        };

        return [
            'supported' => true,
            'status' => $mapped,
            'provider_refund_id' => $data['id'],
            'message' => "PayPal refund {$data['id']} status is {$ppStatus}.",
            'raw' => $data,
        ];
    }

    public function verifyCredentials(array $credentials, string $environment): array
    {
        try {
            $this->getAccessToken($credentials, $environment);

            return [
                'success' => true,
                'message' => "PayPal {$environment} credentials verified successfully.",
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
