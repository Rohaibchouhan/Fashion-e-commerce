<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\BankGateway;
use App\Services\Payments\BankTransferGateway;
use App\Services\Payments\CardGateway;
use App\Services\Payments\CodGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PayPalGateway;
use App\Services\Payments\StripeGateway;
use App\Services\Payments\TestGateway;
use Exception;
use Tests\TestCase;

class LegacyGatewayIsolationTest extends TestCase
{
    public function test_payment_manager_resolves_only_active_gateways_never_legacy_classes(): void
    {
        $manager = new PaymentManager();

        $this->assertInstanceOf(StripeGateway::class, $manager->gateway('stripe'));
        $this->assertInstanceOf(StripeGateway::class, $manager->gateway('card'));
        $this->assertInstanceOf(PayPalGateway::class, $manager->gateway('paypal'));
        $this->assertInstanceOf(CodGateway::class, $manager->gateway('cod'));
        $this->assertInstanceOf(BankGateway::class, $manager->gateway('bank'));
        $this->assertInstanceOf(BankGateway::class, $manager->gateway('bank_transfer'));
        $this->assertInstanceOf(TestGateway::class, $manager->gateway('test'));

        $this->assertNotInstanceOf(CardGateway::class, $manager->gateway('card'));
        $this->assertNotInstanceOf(BankTransferGateway::class, $manager->gateway('bank_transfer'));
    }

    public function test_legacy_card_gateway_cannot_fabricate_payment_or_refund(): void
    {
        $gateway = new CardGateway();
        $order = new Order(['order_number' => 'WD-TEST-1']);
        $payment = new Payment(['amount' => 50.00]);

        try {
            $gateway->initiatePayment($order, []);
            $this->fail('Expected legacy CardGateway::initiatePayment to throw.');
        } catch (Exception $e) {
            $this->assertStringContainsString('retired and disabled', $e->getMessage());
        }

        $refundResult = $gateway->processRefund($payment, 50.00, 'Test', 'idem-1');
        $this->assertFalse($refundResult['success']);
        $this->assertNull($refundResult['refund_id']);
    }

    public function test_legacy_bank_transfer_gateway_cannot_fabricate_bank_details_or_refund(): void
    {
        $gateway = new BankTransferGateway();
        $order = new Order(['order_number' => 'WD-TEST-2']);
        $payment = new Payment(['amount' => 50.00]);

        try {
            $gateway->initiatePayment($order, []);
            $this->fail('Expected legacy BankTransferGateway::initiatePayment to throw.');
        } catch (Exception $e) {
            $this->assertStringContainsString('retired and disabled', $e->getMessage());
            $this->assertStringNotContainsString('Chase', $e->getMessage());
        }

        $refundResult = $gateway->processRefund($payment, 50.00, 'Test', 'idem-2');
        $this->assertFalse($refundResult['success']);
        $this->assertNull($refundResult['refund_id']);
    }
}
