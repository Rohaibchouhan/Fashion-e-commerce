<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Http\Request;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class OrderResourceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeOrder(array $attributes = []): Order
    {
        $order = new Order(array_merge([
            'order_number' => 'WD-TEST-100',
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'fulfillment_status' => FulfillmentStatus::UNFULFILLED,
            'subtotal' => 100.00,
            'discount' => 0.00,
            'shipping' => 10.00,
            'tax' => 8.00,
            'total' => 118.00,
            'payment_method' => 'cod',
            'payment_last4' => null,
            'shipping_address' => ['city' => 'Austin'],
            'billing_address' => ['city' => 'Austin'],
        ], $attributes));

        $order->id = 100;
        $order->created_at = now();
        $order->updated_at = now();
        $order->setRelation('items', collect());
        $order->setRelation('reviews', collect());
        $order->setRelation('statusHistories', collect());

        return $order;
    }

    #[RunInSeparateProcess]
    public function test_returns_actual_payment_last4_when_present(): void
    {
        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('tax_rate_percentage', 8.00)->once()->andReturn(8.00);

        $payment = new Payment(['payment_method' => 'stripe', 'status' => PaymentStatus::PAID]);
        $order = $this->makeOrder([
            'payment_method' => 'stripe',
            'payment_status' => PaymentStatus::PAID,
            'payment_last4' => '4242',
        ]);
        $order->setRelation('latestPayment', $payment);

        $payload = (new OrderResource($order))->toArray(Request::create('/api/v1/orders/WD-TEST-100'));

        $this->assertSame('4242', $payload['paymentLast4']);
    }

    #[RunInSeparateProcess]
    public function test_returns_null_when_card_details_are_missing_and_never_falls_back_to_8821(): void
    {
        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('tax_rate_percentage', 8.00)->twice()->andReturn(8.00);

        $payment = new Payment(['payment_method' => 'stripe', 'status' => PaymentStatus::PAID]);
        $orderNull = $this->makeOrder([
            'payment_method' => 'stripe',
            'payment_last4' => null,
        ]);
        $orderNull->setRelation('latestPayment', $payment);

        $orderEmpty = $this->makeOrder([
            'payment_method' => 'stripe',
            'payment_last4' => '',
        ]);
        $orderEmpty->setRelation('latestPayment', $payment);

        $payloadNull = (new OrderResource($orderNull))->toArray(Request::create('/api/v1/orders/WD-TEST-100'));
        $payloadEmpty = (new OrderResource($orderEmpty))->toArray(Request::create('/api/v1/orders/WD-TEST-100'));

        $this->assertNull($payloadNull['paymentLast4']);
        $this->assertNull($payloadEmpty['paymentLast4']);
        $this->assertNotSame('8821', $payloadNull['paymentLast4']);
        $this->assertNotSame('8821', $payloadEmpty['paymentLast4']);
    }

    #[RunInSeparateProcess]
    public function test_returns_null_for_non_card_methods_and_missing_payment_relationship(): void
    {
        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('tax_rate_percentage', 8.00)->twice()->andReturn(8.00);

        $codOrder = $this->makeOrder([
            'payment_method' => 'cod',
            'payment_last4' => null,
        ]);
        $codOrder->setRelation('latestPayment', new Payment(['payment_method' => 'cod']));

        $noPaymentOrder = $this->makeOrder([
            'payment_method' => 'bank_transfer',
            'payment_last4' => null,
        ]);
        $noPaymentOrder->setRelation('latestPayment', null);

        $codPayload = (new OrderResource($codOrder))->toArray(Request::create('/api/v1/orders/WD-TEST-100'));
        $noPayPayload = (new OrderResource($noPaymentOrder))->toArray(Request::create('/api/v1/orders/WD-TEST-100'));

        $this->assertNull($codPayload['paymentLast4']);
        $this->assertNull($noPayPayload['paymentLast4']);
    }
}
