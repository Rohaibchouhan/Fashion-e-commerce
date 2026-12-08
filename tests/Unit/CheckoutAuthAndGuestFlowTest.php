<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Api\V1\Orders\OrderController;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionMethod;
use Tests\TestCase;

class CheckoutAuthAndGuestFlowTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeCheckoutService(): CheckoutService
    {
        return new CheckoutService(
            Mockery::mock(AuthService::class),
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            Mockery::mock(CartService::class)
        );
    }

    #[RunInSeparateProcess]
    public function test_resolve_shipping_and_billing_address_rejects_other_customers_saved_address(): void
    {
        $foreignAddress = Mockery::mock('alias:' . Address::class);
        $foreignAddress->id = 99;
        $foreignAddress->user_id = 2; // belongs to another user
        $foreignAddress->shouldReceive('find')->with(99)->twice()->andReturn($foreignAddress);

        $customer = new User(['name' => 'Owner', 'email' => 'owner@example.com']);
        $customer->id = 1;

        $service = $this->makeCheckoutService();
        $resolveShip = new ReflectionMethod($service, 'resolveShippingAddress');
        $resolveShip->setAccessible(true);

        try {
            $resolveShip->invoke($service, ['shipping_address_id' => 99], $customer);
            $this->fail('Expected foreign shipping address rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('does not belong to your account', $e->getMessage());
        }

        $resolveBill = new ReflectionMethod($service, 'resolveBillingAddress');
        $resolveBill->setAccessible(true);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('does not belong to your account');
        $resolveBill->invoke($service, ['billing_same_as_shipping' => false, 'billing_address_id' => 99], $customer, []);
    }

    #[RunInSeparateProcess]
    public function test_idempotency_replay_blocks_cross_user_and_cross_guest_session_access(): void
    {
        $existingCustomer = new User(['email' => 'alice@example.com']);
        $existingCustomer->id = 10;

        $existingOrder = Mockery::mock('alias:' . Order::class);
        $existingOrder->id = 500;
        $existingOrder->customer_id = 10;
        $existingOrder->guest_session_id = 'sess_alice';
        $existingOrder->customer = $existingCustomer;

        $query = Mockery::mock();
        $query->shouldReceive('with')->twice()->andReturnSelf();
        $query->shouldReceive('first')->twice()->andReturn($existingOrder);
        $existingOrder->shouldReceive('where')->with('idempotency_key', 'idem-key-1')->twice()->andReturn($query);

        $service = $this->makeCheckoutService();

        // Authenticated user #20 cannot replay user #10's idempotency key
        $otherUser = new User(['email' => 'bob@example.com']);
        $otherUser->id = 20;

        try {
            $service->processCheckout(['idempotency_key' => 'idem-key-1', 'items' => []], $otherUser, null);
            $this->fail('Expected cross-user idempotency rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('another customer order', $e->getMessage());
        }

        // Different guest session cannot replay sess_alice's idempotency key
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('another guest session order');
        $service->processCheckout(['idempotency_key' => 'idem-key-1', 'items' => []], null, 'sess_attacker');
    }

    #[RunInSeparateProcess]
    public function test_find_or_create_customer_for_checkout_rejects_existing_email(): void
    {
        $existingUser = Mockery::mock('alias:' . User::class);
        $existingUser->id = 5;
        $existingUser->email = 'existing@example.com';

        $q = Mockery::mock();
        $q->shouldReceive('first')->once()->andReturn($existingUser);
        $existingUser->shouldReceive('where')->with('email', 'existing@example.com')->once()->andReturn($q);

        $this->expectException(ValidationException::class);
        (new AuthService())->findOrCreateCustomerForCheckout([
            'name' => 'Impersonator',
            'email' => ' EXISTING@example.com ',
        ]);
    }

    public function test_guest_order_confirmation_payload_minimizes_sensitive_pii(): void
    {
        $order = new Order([
            'order_number' => 'WD-GUEST1',
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'fulfillment_status' => FulfillmentStatus::UNFULFILLED,
            'subtotal' => 50.00,
            'discount' => 0.00,
            'shipping' => 10.00,
            'tax' => 4.00,
            'total' => 64.00,
            'shipping_address' => [
                'firstName' => 'Guest',
                'lastName' => 'User',
                'street' => '742 Evergreen Terrace',
                'city' => 'Springfield',
                'state' => 'IL',
                'zipCode' => '62701',
                'country' => 'US',
                'phone' => '555-0199',
                'email' => 'guest@example.com',
            ],
            'billing_address' => ['street' => 'Private Billing St'],
            'notes' => 'Internal note',
        ]);
        $order->id = 700;
        $order->created_at = now();
        $order->setRelation('items', collect());

        $orderService = Mockery::mock(OrderService::class);
        $orderService->shouldReceive('getOrderConfirmation')
            ->with('WD-GUEST1', null, 'plain-token-123')
            ->once()
            ->andReturn(['order' => $order, 'access' => 'guest_token']);

        $controller = new OrderController($orderService);
        $request = Request::create('/api/v1/orders/WD-GUEST1/confirmation', 'POST', [], [], [], [
            'HTTP_X_ORDER_CONFIRMATION_TOKEN' => 'plain-token-123',
        ]);

        $response = $controller->confirmation($request, 'WD-GUEST1');
        $json = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('guest_token', $json['access']);
        $this->assertArrayNotHasKey('billingAddress', $json['data']);
        $this->assertArrayNotHasKey('notes', $json['data']);
        $this->assertArrayNotHasKey('street', $json['data']['shippingAddress']);
        $this->assertArrayNotHasKey('phone', $json['data']['shippingAddress']);
        $this->assertArrayNotHasKey('email', $json['data']['shippingAddress']);
    }
}
