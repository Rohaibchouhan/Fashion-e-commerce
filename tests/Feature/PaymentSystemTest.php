<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentWebhookEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        app(PaymentManager::class)->ensureProvidersSeeded();

        ShippingMethod::firstOrCreate(
            ['code' => 'standard'],
            [
                'name' => 'Standard Shipping',
                'description' => '3-5 business days',
                'base_cost' => 10.00,
                'free_shipping_threshold' => 200.00,
                'estimated_days_min' => 3,
                'estimated_days_max' => 5,
                'is_active' => true,
            ]
        );

        Setting::set('payment_environment', 'test', 'payments', 'string');
        Setting::set('payment_live_mode_activated', '0', 'payments', 'boolean');
    }

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Administrator', 'description' => 'Full access']
        );

        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    protected function createCheckoutProduct(): array
    {
        $category = Category::firstOrCreate(
            ['slug' => 'test-apparel'],
            ['name' => 'Test Apparel', 'is_active' => true]
        );

        $product = Product::create([
            'name' => 'Essential Cotton Tee',
            'slug' => 'essential-cotton-tee-' . Str::random(6),
            'sku' => 'TEE-' . Str::upper(Str::random(6)),
            'category_id' => $category->id,
            'regular_price' => 50.00,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'VAR-' . Str::upper(Str::random(6)),
            'size' => 'M',
            'color' => 'Black',
            'price' => 50.00,
            'stock' => 20,
            'is_active' => true,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 20,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        return [$product, $variant];
    }

    protected function configureStripeSandbox(): void
    {
        $provider = PaymentProvider::where('code', 'stripe')->firstOrFail();
        $provider->update([
            'is_enabled' => true,
            'environment' => 'test',
            'test_credentials' => [
                'publishable_key' => 'pk_test_123456',
                'secret_key' => 'sk_test_1234567890',
                'webhook_secret' => 'whsec_test_stripe_secret',
            ],
            'live_credentials' => [
                'publishable_key' => 'pk_live_123456',
                'secret_key' => 'sk_live_1234567890',
                'webhook_secret' => 'whsec_live_stripe_secret',
            ],
        ]);
    }

    protected function configurePayPalSandbox(): void
    {
        $provider = PaymentProvider::where('code', 'paypal')->firstOrFail();
        $provider->update([
            'is_enabled' => true,
            'environment' => 'test',
            'test_credentials' => [
                'client_id' => 'sb-paypal-client-id',
                'client_secret' => 'sb-paypal-client-secret',
                'webhook_id' => 'WH-PAYPAL-TEST-123',
            ],
            'live_credentials' => [
                'client_id' => 'live-paypal-client-id',
                'client_secret' => 'live-paypal-client-secret',
                'webhook_id' => 'WH-PAYPAL-LIVE-123',
            ],
        ]);
    }

    protected function placeOrderViaCheckout(User $customer, string $paymentType, ?string $idempotencyKey = null)
    {
        [$product, $variant] = $this->createCheckoutProduct();

        return $this->actingAs($customer, 'sanctum')
            ->withHeaders([
                'X-Idempotency-Key' => $idempotencyKey ?? Str::uuid()->toString(),
            ])
            ->postJson('/api/v1/checkout/process', [
                'items' => [
                    [
                        'productId' => $product->id,
                        'variantId' => $variant->id,
                        'quantity' => 1,
                    ],
                ],
                'shippingAddress' => [
                    'firstName' => 'Jane',
                    'lastName' => 'Doe',
                    'street' => '123 Mercer St',
                    'city' => 'New York',
                    'state' => 'NY',
                    'zipCode' => '10012',
                    'country' => 'United States',
                ],
                'shippingMethodId' => 'standard',
                'paymentMethod' => [
                    'type' => $paymentType,
                ],
            ]);
    }

    protected function stripeSigHeader(string $rawBody, string $secret, ?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $sig = hash_hmac('sha256', "{$ts}.{$rawBody}", $secret);
        return "t={$ts},v1={$sig}";
    }

    public function test_stripe_successful_sandbox_payment_and_webhook_confirmation(): void
    {
        $this->configureStripeSandbox();
        $customer = User::factory()->create(['status' => 'active']);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_session_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_session_001',
                'payment_intent' => 'pi_test_001',
            ], 200),
        ]);

        $res = $this->placeOrderViaCheckout($customer, 'stripe');
        $res->assertStatus(201)
            ->assertJsonPath('data.payment.provider', 'stripe')
            ->assertJsonPath('data.payment.is_test', true)
            ->assertJsonPath('data.payment.requires_redirect', true)
            ->assertJsonPath('data.payment.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_session_001');

        $orderNumber = $res->json('data.order.orderNumber');
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $payment = $order->latestPayment;

        $this->assertEquals(PaymentStatus::PENDING, $order->payment_status);
        $this->assertEquals('cs_test_session_001', $payment->provider_checkout_id);

        // Send verified Stripe webhook
        $webhookPayload = [
            'id' => 'evt_stripe_success_001',
            'type' => 'checkout.session.completed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'cs_test_session_001',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_test_001',
                    'amount_total' => (int) round((float) $order->total * 100),
                    'currency' => 'usd',
                    'client_reference_id' => $orderNumber,
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'order_number' => $orderNumber,
                        'payment_id' => (string) $payment->id,
                    ],
                ],
            ],
        ];
        $rawBody = json_encode($webhookPayload);
        $sig = $this->stripeSigHeader($rawBody, 'whsec_test_stripe_secret');

        $whRes = $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $rawBody);

        $whRes->assertStatus(200)->assertJsonPath('success', true);

        $order->refresh();
        $payment->refresh();
        $this->assertEquals(PaymentStatus::PAID, $order->payment_status);
        $this->assertEquals(OrderStatus::CONFIRMED, $order->status);
        $this->assertEquals(PaymentStatus::PAID, $payment->status);
        $this->assertEquals('pi_test_001', $payment->transaction_id);
        $this->assertTrue($payment->is_test);
    }

    public function test_stripe_failed_and_cancelled_payments_and_webhook_signature_rejection(): void
    {
        $this->configureStripeSandbox();
        $customer = User::factory()->create(['status' => 'active']);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_session_fail',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_session_fail',
            ], 200),
        ]);

        $res = $this->placeOrderViaCheckout($customer, 'stripe');
        $res->assertStatus(201);
        $orderNumber = $res->json('data.order.orderNumber');
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $payment = $order->latestPayment;

        // Invalid signature rejected
        $badPayload = json_encode([
            'id' => 'evt_bad_sig',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['metadata' => ['order_id' => $order->id]]],
        ]);
        $badRes = $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't=' . time() . ',v1=invalid_hmac',
            'CONTENT_TYPE' => 'application/json',
        ], $badPayload);
        $badRes->assertStatus(400);
        $this->assertEquals(PaymentStatus::PENDING, $order->fresh()->payment_status);

        // Failed payment webhook
        $failPayload = [
            'id' => 'evt_stripe_fail_001',
            'type' => 'payment_intent.payment_failed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'pi_fail_001',
                    'last_payment_error' => ['message' => 'Your card was declined.'],
                    'metadata' => ['order_id' => (string) $order->id, 'payment_id' => (string) $payment->id],
                ],
            ],
        ];
        $rawFail = json_encode($failPayload);
        $sigFail = $this->stripeSigHeader($rawFail, 'whsec_test_stripe_secret');
        $failRes = $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sigFail,
            'CONTENT_TYPE' => 'application/json',
        ], $rawFail);
        $failRes->assertStatus(200);
        $this->assertEquals(PaymentStatus::FAILED, $payment->fresh()->status);

        // Cancel flow on a new order
        $res2 = $this->placeOrderViaCheckout($customer, 'stripe');
        $orderNumber2 = $res2->json('data.order.orderNumber');
        $this->postJson('/api/v1/payments/cancel', [
            'order_number' => $orderNumber2,
            'provider' => 'stripe',
        ])->assertStatus(200);

        $order2 = Order::where('order_number', $orderNumber2)->firstOrFail();
        $this->assertEquals(PaymentStatus::CANCELLED, $order2->payment_status);
    }

    public function test_paypal_sandbox_order_creation_capture_and_webhook_verification(): void
    {
        $this->configurePayPalSandbox();
        $customer = User::factory()->create(['status' => 'active']);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'pp_sandbox_token_123',
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL_ORD_001',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL_ORD_001'],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL_ORD_001/capture' => function ($request) {
                $order = Order::latest()->first();
                return Http::response([
                    'id' => 'PAYPAL_ORD_001',
                    'status' => 'COMPLETED',
                    'purchase_units' => [[
                        'payments' => [
                            'captures' => [[
                                'id' => 'CAP_PP_001',
                                'status' => 'COMPLETED',
                                'amount' => ['value' => number_format((float) $order->total, 2, '.', ''), 'currency_code' => 'USD'],
                            ]],
                        ],
                    ]],
                ], 201);
            },
            'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
                'verification_status' => 'SUCCESS',
            ], 200),
        ]);

        $res = $this->placeOrderViaCheckout($customer, 'paypal');
        $res->assertStatus(201)
            ->assertJsonPath('data.payment.provider', 'paypal')
            ->assertJsonPath('data.payment.requires_redirect', true)
            ->assertJsonPath('data.payment.checkout_url', 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL_ORD_001');

        $orderNumber = $res->json('data.order.orderNumber');

        // Return capture verification
        $capRes = $this->postJson('/api/v1/payments/verify-return', [
            'order_number' => $orderNumber,
            'provider' => 'paypal',
            'token' => 'PAYPAL_ORD_001',
        ]);
        $capRes->assertStatus(200)
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.payment.transaction_id', 'CAP_PP_001');

        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->assertEquals(PaymentStatus::PAID, $order->payment_status);

        // PayPal webhook verification
        $whPayload = [
            'id' => 'WH-EVT-PP-001',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP_PP_001',
                'amount' => ['value' => number_format((float) $order->total, 2, '.', ''), 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PAYPAL_ORD_001']],
            ],
        ];
        $whRaw = json_encode($whPayload);
        $whRes = $this->call('POST', '/api/v1/payments/webhook/paypal', [], [], [], [
            'HTTP_PAYPAL_TRANSMISSION_ID' => 'trans-1',
            'HTTP_PAYPAL_TRANSMISSION_TIME' => '2026-12-05T12:00:00Z',
            'HTTP_PAYPAL_CERT_URL' => 'https://api.sandbox.paypal.com/cert.pem',
            'HTTP_PAYPAL_AUTH_ALGO' => 'SHA256withRSA',
            'HTTP_PAYPAL_TRANSMISSION_SIG' => 'sig-xyz',
            'CONTENT_TYPE' => 'application/json',
        ], $whRaw);

        $whRes->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_duplicate_webhook_and_duplicate_payment_are_prevented(): void
    {
        $this->configureStripeSandbox();
        $customer = User::factory()->create(['status' => 'active']);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_dup_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_dup_001',
            ], 200),
        ]);

        [$product, $variant] = $this->createCheckoutProduct();
        $idempKey = 'idemp-' . Str::random(10);
        $checkoutBody = [
            'items' => [
                ['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1],
            ],
            'shippingAddress' => [
                'firstName' => 'Jane',
                'lastName' => 'Doe',
                'street' => '123 Mercer St',
                'city' => 'New York',
                'state' => 'NY',
                'zipCode' => '10012',
                'country' => 'United States',
            ],
            'shippingMethodId' => 'standard',
            'paymentMethod' => ['type' => 'stripe'],
        ];

        $res1 = $this->actingAs($customer, 'sanctum')
            ->withHeaders(['X-Idempotency-Key' => $idempKey])
            ->postJson('/api/v1/checkout/process', $checkoutBody);
        $res1->assertStatus(201);
        $orderNumber = $res1->json('data.order.orderNumber');
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $payment = $order->latestPayment;

        // Duplicate checkout with same idempotency key replays without creating a second payment
        $res2 = $this->actingAs($customer, 'sanctum')
            ->withHeaders(['X-Idempotency-Key' => $idempKey])
            ->postJson('/api/v1/checkout/process', $checkoutBody);
        $res2->assertStatus(201)->assertJsonPath('data.idempotent_replay', true);
        $this->assertEquals(1, Payment::where('order_id', $order->id)->count());

        $webhookPayload = [
            'id' => 'evt_dup_check_001',
            'type' => 'checkout.session.completed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'cs_test_dup_001',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_dup_001',
                    'amount_total' => (int) round((float) $order->total * 100),
                    'currency' => 'usd',
                    'metadata' => ['order_id' => (string) $order->id, 'payment_id' => (string) $payment->id],
                ],
            ],
        ];
        $raw = json_encode($webhookPayload);
        $sig = $this->stripeSigHeader($raw, 'whsec_test_stripe_secret');

        $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $raw)->assertStatus(200);

        $secondWh = $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $raw);

        $secondWh->assertStatus(200)->assertJsonPath('duplicate', true);
        $this->assertEquals(1, PaymentWebhookEvent::where('event_id', 'evt_dup_check_001')->count());
    }

    public function test_payment_amount_mismatch_protection(): void
    {
        $this->configureStripeSandbox();
        $customer = User::factory()->create(['status' => 'active']);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_mismatch',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_mismatch',
            ], 200),
        ]);

        $res = $this->placeOrderViaCheckout($customer, 'stripe');
        $order = Order::where('order_number', $res->json('data.order.orderNumber'))->firstOrFail();
        $payment = $order->latestPayment;

        $tamperedPayload = [
            'id' => 'evt_mismatch_001',
            'type' => 'checkout.session.completed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'cs_test_mismatch',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_mismatch_001',
                    'amount_total' => 100, // $1.00 instead of actual order total
                    'currency' => 'usd',
                    'metadata' => ['order_id' => (string) $order->id, 'payment_id' => (string) $payment->id],
                ],
            ],
        ];
        $raw = json_encode($tamperedPayload);
        $sig = $this->stripeSigHeader($raw, 'whsec_test_stripe_secret');

        $whRes = $this->call('POST', '/api/v1/payments/webhook/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $raw);

        $whRes->assertStatus(400);
        $this->assertEquals(PaymentStatus::PENDING, $order->fresh()->payment_status);
    }

    public function test_cod_order_remains_unpaid_until_admin_records_collection(): void
    {
        $customer = User::factory()->create(['status' => 'active']);
        $admin = $this->createAdminUser();

        $res = $this->placeOrderViaCheckout($customer, 'cod');
        $res->assertStatus(201)->assertJsonPath('data.payment.provider', 'cod');

        $order = Order::where('order_number', $res->json('data.order.orderNumber'))->firstOrFail();
        $payment = $order->latestPayment;

        $this->assertEquals(PaymentStatus::PENDING, $order->payment_status);
        $this->assertEquals(PaymentStatus::PENDING, $payment->status);
        $this->assertEquals('pending', $payment->cod_collection_status);

        // Admin records COD collection
        $this->actingAs($admin)
            ->post(route('admin.payments.cod_collection', $payment->id), [
                'collection_status' => 'collected',
                'cod_notes' => 'Collected by courier #44',
            ])
            ->assertRedirect();

        $order->refresh();
        $payment->refresh();
        $this->assertEquals(PaymentStatus::PAID, $order->payment_status);
        $this->assertEquals(PaymentStatus::PAID, $payment->status);
        $this->assertEquals('collected', $payment->cod_collection_status);
        $this->assertEquals($admin->id, $payment->cod_collected_by);
    }

    public function test_refund_processing_via_stripe_api(): void
    {
        $this->configureStripeSandbox();
        $customer = User::factory()->create(['status' => 'active']);
        $admin = $this->createAdminUser();

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_ref_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_ref_001',
            ], 200),
            'https://api.stripe.com/v1/refunds' => Http::response([
                'id' => 're_test_001',
                'status' => 'succeeded',
            ], 200),
        ]);

        $res = $this->placeOrderViaCheckout($customer, 'stripe');
        $order = Order::where('order_number', $res->json('data.order.orderNumber'))->firstOrFail();
        $payment = $order->latestPayment;

        app(PaymentService::class)->confirmPayment($order, 'pi_ref_001', 'stripe');
        $payment->refresh();
        $payment->update(['provider_payment_id' => 'pi_ref_001']);

        $this->actingAs($admin)
            ->post(route('admin.payments.refund', $payment->id), [
                'amount' => (float) $payment->amount,
                'reason' => 'Customer requested cancellation',
            ])
            ->assertRedirect();

        $this->assertEquals(PaymentStatus::REFUNDED, $payment->fresh()->status);
        $this->assertEquals(PaymentStatus::REFUNDED, $order->fresh()->payment_status);
    }

    public function test_test_live_credential_separation_and_secret_protection(): void
    {
        $this->configureStripeSandbox();
        $manager = app(PaymentManager::class);

        // Test mode only returns test credentials
        $testCreds = $manager->getCredentials('stripe', 'test');
        $this->assertEquals('sk_test_1234567890', $testCreds['secret_key']);

        // Live mode only returns live credentials
        $liveCreds = $manager->getCredentials('stripe', 'live');
        $this->assertEquals('sk_live_1234567890', $liveCreds['secret_key']);

        // Public API never exposes secrets
        $publicRes = $this->getJson('/api/v1/payments/methods');
        $publicRes->assertStatus(200);
        $body = $publicRes->getContent();
        $this->assertStringNotContainsString('sk_test_1234567890', $body);
        $this->assertStringNotContainsString('sk_live_1234567890', $body);
        $this->assertStringNotContainsString('whsec_', $body);

        // Admin provider page masks secrets
        $admin = $this->createAdminUser();
        $adminRes = $this->actingAs($admin)->get(route('admin.payments.providers'));
        $adminRes->assertStatus(200);
        $adminHtml = $adminRes->getContent();
        $this->assertStringNotContainsString('sk_test_1234567890', $adminHtml);
        $this->assertStringNotContainsString('sk_live_1234567890', $adminHtml);
    }

    public function test_unauthorized_admin_access_is_blocked(): void
    {
        $customer = User::factory()->create(['status' => 'active']);

        $this->assertContains($this->actingAs($customer)->get(route('admin.payments'))->getStatusCode(), [302, 403]);
        $this->assertContains($this->actingAs($customer)->get(route('admin.payments.providers'))->getStatusCode(), [302, 403]);
        $this->assertContains($this->actingAs($customer)->post(route('admin.payments.environment'), [
            'environment' => 'live',
            'confirm_live' => '1',
        ])->getStatusCode(), [302, 403]);
    }
}
