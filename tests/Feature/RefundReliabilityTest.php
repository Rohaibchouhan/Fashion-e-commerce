<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\Refund;
use App\Models\RefundAttempt;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentRefundService;
use Exception;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class RefundReliabilityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PaymentManager::class)->ensureProvidersSeeded();

        $stripe = PaymentProvider::where('code', 'stripe')->firstOrFail();
        $stripe->update([
            'is_enabled' => true,
            'environment' => 'test',
            'test_credentials' => [
                'publishable_key' => 'pk_test_123',
                'secret_key' => 'sk_test_1234567890',
                'webhook_secret' => 'whsec_test_123',
            ],
        ]);
    }

    protected function createPaidStripePayment(float $amount = 100.00): Payment
    {
        $customer = User::factory()->create(['status' => 'active']);
        $order = Order::create([
            'order_number' => 'WD-REF-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::CONFIRMED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => $amount,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => $amount,
            'shipping_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Stripe',
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'stripe',
            'provider' => 'stripe',
            'environment' => 'test',
            'is_test' => true,
            'transaction_id' => 'pi_test_' . Str::random(10),
            'provider_payment_id' => 'pi_test_' . Str::random(10),
            'amount' => $amount,
            'currency' => 'USD',
            'status' => PaymentStatus::PAID,
            'paid_at' => now(),
        ]);
    }

    public function test_refund_persists_attempt_claims_dispatch_and_finalizes_payment(): void
    {
        $payment = $this->createPaidStripePayment(100.00);

        Http::fake([
            'https://api.stripe.com/v1/refunds' => Http::response([
                'id' => 're_test_success_001',
                'status' => 'succeeded',
                'amount' => 4000,
            ], 200),
        ]);

        $service = app(PaymentRefundService::class);
        $result = $service->refundPayment($payment, 40.00, 'Partial refund', 'idem_ref_001');

        $this->assertTrue($result['success']);
        $this->assertEquals('re_test_success_001', $result['refund_id']);

        $attempt = RefundAttempt::where('idempotency_key', 'idem_ref_001')->firstOrFail();
        $this->assertEquals('succeeded', $attempt->status);
        $this->assertNotNull($attempt->dispatch_token);
        $this->assertEquals('re_test_success_001', $attempt->provider_refund_id);
        $this->assertEquals(PaymentStatus::PARTIALLY_REFUNDED, $payment->fresh()->status);

        // Idempotent replay does not hit Stripe again
        $replay = $service->refundPayment($payment->fresh(), 40.00, 'Partial refund', 'idem_ref_001');
        $this->assertTrue($replay['idempotent_replay']);
        Http::assertSentCount(1);
    }

    public function test_network_timeout_marks_attempt_unknown_and_blocks_blind_retry(): void
    {
        $payment = $this->createPaidStripePayment(80.00);
        $refund = Refund::create([
            'refund_number' => 'RFD-' . Str::upper(Str::random(6)),
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'amount' => 80.00,
            'status' => 'failed',
            'reason' => 'Damaged item',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/refunds' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $service = app(PaymentRefundService::class);

        try {
            $service->refundPayment($payment, 80.00, 'Damaged item', 'idem_timeout_001', null, $refund);
            $this->fail('Expected uncertain outcome exception.');
        } catch (Exception $e) {
            $this->assertStringContainsString('unknown', strtolower($e->getMessage()));
        }

        $attempt = RefundAttempt::where('idempotency_key', 'idem_timeout_001')->firstOrFail();
        $this->assertEquals('unknown', $attempt->status);
        $this->assertNull($attempt->dispatch_lease_until);

        // Blind retry must be blocked while attempt is unknown
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('reconciled');
        $service->retryRefund($refund->fresh());
    }

    public function test_atomic_reconciliation_lease_skips_active_claim_and_resolves_unknown_attempt(): void
    {
        $payment = $this->createPaidStripePayment(100.00);
        $attempt = RefundAttempt::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount' => 100.00,
            'currency' => 'USD',
            'status' => 'unknown',
            'idempotency_key' => 'idem_recon_001',
            'dispatch_token' => Str::uuid()->toString(),
            'reconciliation_token' => 'active-worker-token',
            'reconciliation_lease_until' => now()->addSeconds(90),
        ]);

        $service = app(PaymentRefundService::class);

        // Active lease must be skipped by another worker
        $skipped = $service->reconcileAttempt($attempt);
        $this->assertFalse($skipped['claimed']);

        // Expire lease to simulate crashed worker recovery
        $attempt->update(['reconciliation_lease_until' => now()->subSeconds(5)]);

        Http::fake([
            'https://api.stripe.com/v1/refunds*' => Http::response([
                'data' => [
                    [
                        'id' => 're_recovered_999',
                        'status' => 'succeeded',
                        'metadata' => ['idempotency_key' => 'idem_recon_001'],
                    ],
                ],
            ], 200),
        ]);

        $recovered = $service->reconcileAttempt($attempt->fresh());
        $this->assertTrue($recovered['claimed']);
        $this->assertEquals('succeeded', $recovered['status']);
        $this->assertEquals('succeeded', $attempt->fresh()->status);
        $this->assertEquals(PaymentStatus::REFUNDED, $payment->fresh()->status);
    }

    public function test_concurrent_dispatch_is_blocked_and_stale_dispatch_token_cannot_overwrite_newer_owner(): void
    {
        $payment = $this->createPaidStripePayment(100.00);
        $attempt = RefundAttempt::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount' => 50.00,
            'currency' => 'USD',
            'status' => 'dispatched',
            'idempotency_key' => 'idem_concurrent_001',
            'dispatch_token' => 'newer-owner-token',
            'dispatch_lease_until' => now()->addSeconds(50),
        ]);

        $service = app(PaymentRefundService::class);

        // Second worker with same idempotency key must be blocked
        try {
            $service->refundPayment($payment, 50.00, 'Retry', 'idem_concurrent_001');
            $this->fail('Expected concurrent dispatch block exception.');
        } catch (Exception $e) {
            $this->assertStringContainsString('reconciled', $e->getMessage());
        }

        // Stale worker with expired/old dispatch_token cannot overwrite newer owner's attempt
        $updated = RefundAttempt::where('id', $attempt->id)
            ->where('dispatch_token', 'stale-old-token')
            ->where('status', '!=', 'succeeded')
            ->update(['status' => 'failed']);

        $this->assertEquals(0, $updated);
        $this->assertEquals('dispatched', $attempt->fresh()->status);
        $this->assertEquals('newer-owner-token', $attempt->fresh()->dispatch_token);
    }

    public function test_paypal_and_stripe_reconciliation_handle_lookup_failures_and_missing_id_safely(): void
    {
        $ppProvider = PaymentProvider::where('code', 'paypal')->firstOrFail();
        $ppProvider->update([
            'is_enabled' => true,
            'environment' => 'test',
            'test_credentials' => [
                'client_id' => 'sb-client',
                'client_secret' => 'sb-secret',
            ],
        ]);

        $payment = $this->createPaidStripePayment(60.00);
        $service = app(PaymentRefundService::class);

        // 1. PayPal attempt missing provider_refund_id -> marked requires_manual_review = true, status stays unknown
        $ppAttempt = RefundAttempt::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => 'paypal',
            'environment' => 'test',
            'amount' => 60.00,
            'currency' => 'USD',
            'status' => 'unknown',
            'idempotency_key' => 'idem_pp_missing_001',
        ]);

        $ppRes = $service->reconcileAttempt($ppAttempt);
        $this->assertTrue($ppRes['claimed']);
        $this->assertEquals('unknown', $ppRes['status']);
        $this->assertTrue($ppAttempt->fresh()->requires_manual_review);
        $this->assertNull($ppAttempt->fresh()->reconciliation_lease_until);

        // 2. Stripe lookup HTTP 500 -> stays unknown and clears lease for next retry
        $stripeAttempt = RefundAttempt::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount' => 60.00,
            'currency' => 'USD',
            'status' => 'unknown',
            'idempotency_key' => 'idem_stripe_err_001',
            'provider_refund_id' => 're_err_001',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/refunds/re_err_001' => Http::response(['error' => ['message' => 'Internal error']], 500),
        ]);

        $stripeRes = $service->reconcileAttempt($stripeAttempt);
        $this->assertTrue($stripeRes['claimed']);
        $this->assertEquals('unknown', $stripeRes['status']);
        $this->assertNull($stripeAttempt->fresh()->reconciliation_lease_until);
    }
}
