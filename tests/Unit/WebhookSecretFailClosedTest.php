<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payments\PayPalGateway;
use App\Services\Payments\StripeGateway;
use App\Services\Payments\TestGateway;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class WebhookSecretFailClosedTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_config_does_not_default_to_hardcoded_test_webhook_secret(): void
    {
        $configured = config('services.test_payment.webhook_secret');
        $this->assertNotSame('whsec_test_payment_sandbox_key_998877', $configured);
    }

    #[RunInSeparateProcess]
    public function test_test_gateway_webhook_fails_closed_when_secret_is_missing(): void
    {
        config(['services.test_payment.webhook_secret' => null]);
        config(['services.test_payment.enabled' => true]);

        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('test_payment_mode_enabled', true)->once()->andReturn(true);

        $rawBody = json_encode(['transaction_id' => 'TEST-123', 'status' => 'paid']);
        $sig = hash_hmac('sha256', $rawBody, 'whsec_test_payment_sandbox_key_998877');

        $result = (new TestGateway())->verifyWebhook(new Payment(['amount' => 25.00]), [], $sig, $rawBody);

        $this->assertFalse($result['verified']);
        $this->assertStringContainsString('not configured', $result['message']);
    }

    #[RunInSeparateProcess]
    public function test_test_gateway_webhook_verifies_valid_signature_and_rejects_invalid_when_secret_configured(): void
    {
        config(['services.test_payment.webhook_secret' => 'unit_test_secret_value']);
        config(['services.test_payment.enabled' => true]);

        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('test_payment_mode_enabled', true)->twice()->andReturn(true);

        $payload = ['transaction_id' => 'TEST-999', 'status' => 'paid', 'amount' => 45.00, 'currency' => 'USD'];
        $rawBody = json_encode($payload);
        $validSig = hash_hmac('sha256', $rawBody, 'unit_test_secret_value');

        $gateway = new TestGateway();
        $ok = $gateway->verifyWebhook(new Payment(['amount' => 45.00]), $payload, $validSig, $rawBody);
        $bad = $gateway->verifyWebhook(new Payment(['amount' => 45.00]), $payload, 'invalid_sig', $rawBody);

        $this->assertTrue($ok['verified']);
        $this->assertSame('TEST-999', $ok['transaction_id']);
        $this->assertFalse($bad['verified']);
    }

    public function test_test_gateway_webhook_fails_closed_in_production_environment(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            config(['services.test_payment.webhook_secret' => 'some_secret']);
            $rawBody = json_encode(['transaction_id' => 'TEST-123', 'status' => 'paid']);
            $sig = hash_hmac('sha256', $rawBody, 'some_secret');

            $result = (new TestGateway())->verifyWebhook(new Payment(['amount' => 10.00]), [], $sig, $rawBody);
            $this->assertFalse($result['verified']);
            $this->assertStringContainsString('forbidden in production', $result['message']);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_stripe_and_paypal_webhooks_fail_closed_when_secrets_missing(): void
    {
        config(['services.stripe.webhook_secret' => null]);
        config(['services.paypal.webhook_id' => null]);

        $stripeRes = (new StripeGateway())->verifyWebhook(new Payment(), [], 't=123,v1=abc', '{}');
        $paypalRes = (new PayPalGateway())->verifyWebhook(new Payment(), [], 'sig', '{}');

        $this->assertFalse($stripeRes['verified']);
        $this->assertStringContainsString('not configured', $stripeRes['message']);
        $this->assertFalse($paypalRes['verified']);
        $this->assertStringContainsString('not configured', $paypalRes['message']);
    }

    public function test_stripe_webhook_verifies_valid_signature_and_rejects_invalid(): void
    {
        $secret = 'whsec_unit_stripe_123';
        $payload = [
            'id' => 'evt_1',
            'type' => 'checkout.session.completed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_test_1',
                    'amount_total' => 5000,
                    'currency' => 'usd',
                ],
            ],
        ];
        $rawBody = json_encode($payload);
        $ts = time();
        $validSig = "t={$ts},v1=" . hash_hmac('sha256', "{$ts}.{$rawBody}", $secret);

        $gateway = new StripeGateway();
        $ok = $gateway->verifyWebhook(new Payment(), $payload, $validSig, $rawBody, [], ['webhook_secret' => $secret], 'test');
        $bad = $gateway->verifyWebhook(new Payment(), $payload, "t={$ts},v1=wrong", $rawBody, [], ['webhook_secret' => $secret], 'test');

        $this->assertTrue($ok['verified']);
        $this->assertSame('pi_test_1', $ok['transaction_id']);
        $this->assertFalse($bad['verified']);
    }
}
