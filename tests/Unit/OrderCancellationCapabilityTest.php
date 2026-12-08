<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Api\V1\Orders\OrderController;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundTransaction;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class OrderCancellationCapabilityTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeOrderResourceArray(OrderStatus $status): array
    {
        $order = new Order([
            'order_number' => 'ORD-TEST-' . strtoupper($status->value),
            'status' => $status,
            'payment_status' => PaymentStatus::PAID,
            'fulfillment_status' => FulfillmentStatus::UNFULFILLED,
            'subtotal' => 100,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 8,
            'total' => 108,
            'payment_method' => 'stripe',
        ]);
        $order->id = 1;
        $order->created_at = now();
        $order->setRelation('items', new Collection());
        $order->setRelation('reviews', new Collection());

        return (new OrderResource($order))->toArray(Request::create('/api/v1/orders/1', 'GET'));
    }

    public function test_can_cancel_is_true_only_for_pre_dispatch_statuses_and_all_statuses_have_transitions(): void
    {
        $cancellable = [
            OrderStatus::PLACED,
            OrderStatus::CONFIRMED,
            OrderStatus::PROCESSING,
            OrderStatus::PACKED,
        ];

        foreach ($cancellable as $status) {
            $payload = $this->makeOrderResourceArray($status);
            $this->assertTrue($payload['canCancel'], "Expected {$status->value} to be cancellable.");
            $this->assertTrue($status->canTransitionTo(OrderStatus::CANCELLED));
        }

        $nonCancellable = [
            OrderStatus::DISPATCHED,
            OrderStatus::IN_TRANSIT,
            OrderStatus::OUT_FOR_DELIVERY,
            OrderStatus::DELIVERED,
            OrderStatus::CANCELLED,
            OrderStatus::PAYMENT_RECEIVED_STOCK_UNAVAILABLE,
        ];

        foreach ($nonCancellable as $status) {
            $payload = $this->makeOrderResourceArray($status);
            $this->assertFalse($payload['canCancel'], "Expected {$status->value} not to be cancellable.");
            $this->assertIsArray($status->allowedTransitions());
            if ($status !== OrderStatus::CANCELLED) {
                $this->assertFalse($status->canTransitionTo(OrderStatus::CANCELLED));
            }
        }
    }

    public function test_customer_order_and_cancel_routes_require_sanctum_and_active_user_middleware(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $indexRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/orders' && in_array('GET', $r->methods(), true));
        $showRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/orders/{orderIdentifier}' && in_array('GET', $r->methods(), true));
        $cancelRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/orders/{orderNumber}/cancel' && in_array('POST', $r->methods(), true));

        $this->assertNotNull($indexRoute);
        $this->assertNotNull($showRoute);
        $this->assertNotNull($cancelRoute);

        foreach ([$indexRoute, $showRoute, $cancelRoute] as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth:sanctum', $middleware);
            $this->assertContains('active.user', $middleware);
        }
    }

    public function test_order_controller_cancel_returns_404_for_missing_or_other_customer_order_and_422_for_blank_reason(): void
    {
        $user = new User();
        $user->id = 10;

        $orderService = Mockery::mock(OrderService::class);
        $orderService->shouldReceive('getOrderForCustomer')
            ->once()
            ->with($user, 'ORD-OTHER-999')
            ->andThrow(new Exception('Order not found or access denied.'));
        $orderService->shouldNotReceive('cancelOrder');

        $controller = new OrderController($orderService);

        $notFoundRequest = Request::create('/api/v1/orders/ORD-OTHER-999/cancel', 'POST', [
            'reason' => 'Changed my mind',
        ]);
        $notFoundRequest->setUserResolver(fn () => $user);

        $notFoundRes = $controller->cancel($notFoundRequest, 'ORD-OTHER-999');
        $this->assertSame(404, $notFoundRes->getStatusCode());

        $blankReasonRequest = Request::create('/api/v1/orders/ORD-123/cancel', 'POST', [
            'reason' => '   ',
        ]);
        $blankReasonRequest->setUserResolver(fn () => $user);

        try {
            $controller->cancel($blankReasonRequest, 'ORD-123');
            $this->fail('Expected ValidationException for blank reason.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }
    }

    #[RunInSeparateProcess]
    public function test_cancel_order_rejects_dispatched_and_stock_unavailable_statuses(): void
    {
        $orderAlias = Mockery::mock('alias:' . Order::class);

        $dispatchedOrder = clone $orderAlias;
        $dispatchedOrder->id = 50;
        $dispatchedOrder->status = OrderStatus::DISPATCHED;

        $unavailableOrder = clone $orderAlias;
        $unavailableOrder->id = 51;
        $unavailableOrder->status = OrderStatus::PAYMENT_RECEIVED_STOCK_UNAVAILABLE;

        $q1 = Mockery::mock();
        $q1->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($dispatchedOrder);
        $q2 = Mockery::mock();
        $q2->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($unavailableOrder);

        $orderAlias->shouldReceive('where')->with('id', 50)->once()->andReturn($q1);
        $orderAlias->shouldReceive('where')->with('id', 51)->once()->andReturn($q2);

        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn (callable $cb) => $cb());

        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldNotReceive('releaseReservationsForOrder');
        $inventory->shouldNotReceive('restoreStockForOrder');

        $payment = Mockery::mock(PaymentService::class);
        $payment->shouldNotReceive('refundPayment');

        $service = new OrderService($inventory, $payment);

        try {
            $service->cancelOrder($dispatchedOrder, 'Changed mind');
            $this->fail('Expected Exception for dispatched order.');
        } catch (Exception $e) {
            $this->assertStringContainsString('already been dispatched', $e->getMessage());
        }

        try {
            $service->cancelOrder($unavailableOrder, 'Changed mind');
            $this->fail('Expected Exception for PAYMENT_RECEIVED_STOCK_UNAVAILABLE.');
        } catch (Exception $e) {
            $this->assertStringContainsString('manual resolution', $e->getMessage());
        }
    }

    #[RunInSeparateProcess]
    public function test_cancel_order_is_idempotent_when_already_cancelled(): void
    {
        $orderAlias = Mockery::mock('alias:' . Order::class);

        $cancelledOrder = clone $orderAlias;
        $cancelledOrder->id = 60;
        $cancelledOrder->status = OrderStatus::CANCELLED;
        $cancelledOrder->shouldReceive('fresh')
            ->once()
            ->with(['items', 'statusHistories', 'payments', 'refunds'])
            ->andReturnSelf();

        $q = Mockery::mock();
        $q->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($cancelledOrder);

        $orderAlias->shouldReceive('where')->with('id', 60)->once()->andReturn($q);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldNotReceive('releaseReservationsForOrder');
        $inventory->shouldNotReceive('restoreStockForOrder');

        $payment = Mockery::mock(PaymentService::class);
        $payment->shouldNotReceive('refundPayment');

        $result = (new OrderService($inventory, $payment))->cancelOrder($cancelledOrder, 'Duplicate click');
        $this->assertSame($cancelledOrder, $result);
    }

    #[RunInSeparateProcess]
    public function test_cancel_unpaid_cod_order_releases_reservations_without_restoring_stock_or_refund(): void
    {
        Event::fake();

        $orderAlias = Mockery::mock('alias:' . Order::class);

        $orderLocked = clone $orderAlias;
        $orderLocked->id = 70;
        $orderLocked->order_number = 'ORD-COD-70';
        $orderLocked->status = OrderStatus::PLACED;
        $orderLocked->payment_status = PaymentStatus::PENDING;
        $orderLocked->fulfillment_status = FulfillmentStatus::UNFULFILLED;
        $orderLocked->total = 120.00;
        $orderLocked->items = new Collection();

        $shipmentsQuery = Mockery::mock();
        $shipmentsQuery->shouldReceive('where->exists')->once()->andReturn(false);
        $orderLocked->shouldReceive('shipments')->once()->andReturn($shipmentsQuery);

        $histories = Mockery::mock(HasMany::class);
        $histories->shouldReceive('create')->once()->withArgs(
            fn (array $data) => $data['previous_status'] === 'placed'
                && $data['new_status'] === 'cancelled'
                && $data['updated_by'] === 9
        );

        $orderLocked->shouldReceive('update')->once()->withArgs(
            fn (array $data) => $data['status'] === OrderStatus::CANCELLED
                && $data['cancellation_reason'] === 'No longer needed'
        );
        $orderLocked->shouldReceive('statusHistories')->once()->andReturn($histories);
        $orderLocked->shouldReceive('revokeConfirmationToken')->once();
        $orderLocked->shouldReceive('fresh')->once()->with(['items', 'statusHistories', 'payments', 'refunds'])->andReturnSelf();

        $orderQ = Mockery::mock();
        $orderQ->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($orderLocked);
        $orderAlias->shouldReceive('where')->with('id', 70)->once()->andReturn($orderQ);

        $paymentQ = Mockery::mock();
        $paymentQ->shouldReceive('lockForUpdate->latest->first')->once()->andReturn(null);
        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->shouldReceive('where')->with('order_id', 70)->once()->andReturn($paymentQ);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldReceive('releaseReservationsForOrder')->once()->with(70, 'No longer needed');
        $inventory->shouldNotReceive('restoreStockForOrder');

        $payment = Mockery::mock(PaymentService::class);
        $payment->shouldNotReceive('refundPayment');

        $actor = new User();
        $actor->id = 9;

        $res = (new OrderService($inventory, $payment))->cancelOrder($orderLocked, '  No longer needed  ', $actor);
        $this->assertSame($orderLocked, $res);
    }

    #[RunInSeparateProcess]
    public function test_cancel_paid_order_restores_stock_and_processes_refund_once(): void
    {
        Event::fake();

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundTxAlias = Mockery::mock('alias:' . RefundTransaction::class);

        $item = new OrderItem(['variant_id' => 101, 'quantity' => 2]);

        $orderLocked = clone $orderAlias;
        $orderLocked->id = 80;
        $orderLocked->order_number = 'ORD-PAID-80';
        $orderLocked->status = OrderStatus::PROCESSING;
        $orderLocked->payment_status = PaymentStatus::PAID;
        $orderLocked->fulfillment_status = FulfillmentStatus::UNFULFILLED;
        $orderLocked->total = 95.00;
        $orderLocked->items = new Collection([$item]);

        $shipmentsQuery = Mockery::mock();
        $shipmentsQuery->shouldReceive('where->exists')->once()->andReturn(false);
        $orderLocked->shouldReceive('shipments')->once()->andReturn($shipmentsQuery);

        $histories = Mockery::mock(HasMany::class);
        $histories->shouldReceive('create')->once()->withArgs(
            fn (array $data) => $data['previous_status'] === 'processing'
                && $data['new_status'] === 'cancelled'
                && str_contains($data['description'], 'Refund #')
        );

        $orderLocked->shouldReceive('update')->once()->withArgs(
            fn (array $data) => $data['status'] === OrderStatus::CANCELLED
        );
        $orderLocked->shouldReceive('statusHistories')->once()->andReturn($histories);
        $orderLocked->shouldReceive('revokeConfirmationToken')->once();
        $orderLocked->shouldReceive('fresh')->once()->with(['items', 'statusHistories', 'payments', 'refunds'])->andReturnSelf();

        $orderQ = Mockery::mock();
        $orderQ->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($orderLocked);
        $orderAlias->shouldReceive('where')->with('id', 80)->once()->andReturn($orderQ);

        $lockedPayment = clone $paymentAlias;
        $lockedPayment->id = 44;
        $lockedPayment->amount = 95.00;
        $lockedPayment->status = PaymentStatus::PAID;
        $lockedPayment->payment_method = 'stripe';

        $paymentQ = Mockery::mock();
        $paymentQ->shouldReceive('lockForUpdate->latest->first')->once()->andReturn($lockedPayment);
        $paymentAlias->shouldReceive('where')->with('order_id', 80)->once()->andReturn($paymentQ);

        $refundModel = clone $refundAlias;
        $refundModel->id = 500;
        $refundModel->refund_number = 'REF-ORD-TEST';
        $refundModel->amount = 95.00;
        $refundModel->status = 'pending';
        $refundModel->shouldReceive('update')->once()->withArgs(function (array $data) use ($refundModel) {
            $refundModel->status = $data['status'];
            return $data['status'] === 'processed' && $data['gateway_refund_id'] === 're_test_123';
        });

        $refundQ = Mockery::mock();
        $refundQ->shouldReceive('first')->once()->andReturn(null);
        $refundAlias->shouldReceive('where')->with('order_id', 80)->once()->andReturn($refundQ);
        $refundAlias->shouldReceive('create')->once()->andReturn($refundModel);

        $refundTxAlias->shouldReceive('create')->once()->withArgs(
            fn (array $data) => $data['refund_id'] === 500 && $data['status'] === 'success'
        );

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldReceive('releaseReservationsForOrder')->once()->with(80, 'Ordered wrong size');
        $inventory->shouldReceive('restoreStockForOrder')->once()->with(80, [['variant_id' => 101, 'quantity' => 2]], 'Ordered wrong size');

        $payment = Mockery::mock(PaymentService::class);
        $payment->shouldReceive('refundPayment')->once()->andReturn(['refund_id' => 're_test_123']);

        $actor = new User();
        $actor->id = 9;

        $res = (new OrderService($inventory, $payment))->cancelOrder($orderLocked, 'Ordered wrong size', $actor);
        $this->assertSame($orderLocked, $res);
    }

    public function test_order_resource_disables_can_cancel_when_fulfillment_status_is_fulfilled(): void
    {
        $order = new Order([
            'order_number' => 'ORD-FULFILLED-1',
            'status' => OrderStatus::PACKED,
            'payment_status' => PaymentStatus::PAID,
            'fulfillment_status' => FulfillmentStatus::FULFILLED,
            'subtotal' => 100,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 8,
            'total' => 108,
            'payment_method' => 'stripe',
        ]);
        $order->id = 2;
        $order->created_at = now();
        $order->setRelation('items', new Collection());
        $order->setRelation('reviews', new Collection());

        $payload = (new OrderResource($order))->toArray(Request::create('/api/v1/orders/2', 'GET'));
        $this->assertFalse($payload['canCancel']);
    }

    #[RunInSeparateProcess]
    public function test_cancel_order_rejects_fulfilled_order_and_dispatched_shipment_even_if_status_is_packed(): void
    {
        $orderAlias = Mockery::mock('alias:' . Order::class);

        $fulfilledOrder = clone $orderAlias;
        $fulfilledOrder->id = 90;
        $fulfilledOrder->status = OrderStatus::PACKED;
        $fulfilledOrder->fulfillment_status = FulfillmentStatus::FULFILLED;

        $shippedPackedOrder = clone $orderAlias;
        $shippedPackedOrder->id = 91;
        $shippedPackedOrder->status = OrderStatus::PACKED;
        $shippedPackedOrder->fulfillment_status = FulfillmentStatus::PARTIALLY_FULFILLED;

        $shipmentsQuery = Mockery::mock();
        $shipmentsQuery->shouldReceive('where->exists')->once()->andReturn(true);
        $shippedPackedOrder->shouldReceive('shipments')->once()->andReturn($shipmentsQuery);

        $q1 = Mockery::mock();
        $q1->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($fulfilledOrder);
        $q2 = Mockery::mock();
        $q2->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($shippedPackedOrder);

        $orderAlias->shouldReceive('where')->with('id', 90)->once()->andReturn($q1);
        $orderAlias->shouldReceive('where')->with('id', 91)->once()->andReturn($q2);

        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn (callable $cb) => $cb());

        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldNotReceive('releaseReservationsForOrder');
        $inventory->shouldNotReceive('restoreStockForOrder');

        $payment = Mockery::mock(PaymentService::class);
        $payment->shouldNotReceive('refundPayment');

        $service = new OrderService($inventory, $payment);

        try {
            $service->cancelOrder($fulfilledOrder, 'Changed mind');
            $this->fail('Expected Exception for fulfilled order.');
        } catch (Exception $e) {
            $this->assertStringContainsString('already been fulfilled', $e->getMessage());
        }

        try {
            $service->cancelOrder($shippedPackedOrder, 'Changed mind');
            $this->fail('Expected Exception for dispatched shipment.');
        } catch (Exception $e) {
            $this->assertStringContainsString('shipment has already been dispatched', $e->getMessage());
        }
    }

    #[RunInSeparateProcess]
    public function test_restore_stock_for_order_restores_exact_quantity_once_and_skips_duplicate(): void
    {
        $movementAlias = Mockery::mock('alias:' . \App\Models\InventoryMovement::class);
        $inventoryAlias = Mockery::mock('alias:' . \App\Models\Inventory::class);
        $variantAlias = Mockery::mock('alias:' . \App\Models\ProductVariant::class);

        // First call: not yet restored
        $checkQ1 = Mockery::mock();
        $checkQ1->shouldReceive('where->where->exists')->once()->andReturn(false);
        // Second call: already restored (idempotency guard)
        $checkQ2 = Mockery::mock();
        $checkQ2->shouldReceive('where->where->exists')->once()->andReturn(true);

        $movementAlias->shouldReceive('where')
            ->with('reference_type', 'App\Models\Order')
            ->twice()
            ->andReturn($checkQ1, $checkQ2);

        $inventoryRow = clone $inventoryAlias;
        $inventoryRow->id = 12;
        $inventoryRow->quantity = 5;
        $inventoryRow->shouldReceive('increment')
            ->once()
            ->with('quantity', 3)
            ->andReturnUsing(function ($col, $amt) use ($inventoryRow) {
                $inventoryRow->quantity += $amt;
                return 1;
            });

        $invQ = Mockery::mock();
        $invQ->shouldReceive('lockForUpdate->first')->once()->andReturn($inventoryRow);
        $inventoryAlias->shouldReceive('where')->with('variant_id', 101)->once()->andReturn($invQ);

        $variantRow = clone $variantAlias;
        $variantRow->shouldReceive('update')->once()->with(['stock' => 8])->andReturn(true);
        $variantAlias->shouldReceive('find')->with(101)->once()->andReturn($variantRow);

        $movementAlias->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['type'] === 'order_cancellation_restore'
                && $data['quantity_change'] === 3
                && $data['quantity_before'] === 5
                && $data['quantity_after'] === 8);

        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn (callable $cb) => $cb());

        $service = new InventoryService();
        $service->restoreStockForOrder(1001, [['variant_id' => 101, 'quantity' => 3]], 'Cancelled');
        // Duplicate call must do nothing
        $service->restoreStockForOrder(1001, [['variant_id' => 101, 'quantity' => 3]], 'Duplicate');

        $this->assertSame(8, $inventoryRow->quantity);
    }

    public function test_order_resource_can_cancel_matches_backend_eligibility_across_all_shipment_states(): void
    {
        $buildOrder = function (
            OrderStatus $status,
            FulfillmentStatus $fulfillmentStatus,
            array $shipments = []
        ): array {
            $order = new Order([
                'order_number' => 'ORD-CASE-' . strtoupper($status->value),
                'status' => $status,
                'payment_status' => PaymentStatus::PAID,
                'fulfillment_status' => $fulfillmentStatus,
                'subtotal' => 100,
                'discount' => 0,
                'shipping' => 0,
                'tax' => 8,
                'total' => 108,
                'payment_method' => 'stripe',
            ]);
            $order->id = 300;
            $order->created_at = now();
            $order->setRelation('items', new Collection());
            $order->setRelation('reviews', new Collection());
            $order->setRelation('shipments', new Collection($shipments));

            return (new OrderResource($order))->toArray(Request::create('/api/v1/orders/300', 'GET'));
        };

        // 1. PACKED, PARTIALLY_FULFILLED, no dispatched shipment (empty & pending with null shipped_at)
        $this->assertTrue($buildOrder(OrderStatus::PACKED, FulfillmentStatus::PARTIALLY_FULFILLED, [])['canCancel']);
        $pendingShipment = new \App\Models\Shipment(['status' => 'pending', 'shipped_at' => null]);
        $this->assertTrue($buildOrder(OrderStatus::PACKED, FulfillmentStatus::PARTIALLY_FULFILLED, [$pendingShipment])['canCancel']);

        // 2. PACKED, FULFILLED
        $this->assertFalse($buildOrder(OrderStatus::PACKED, FulfillmentStatus::FULFILLED, [])['canCancel']);

        // 3. PACKED, shipment with non-null shipped_at
        $shippedAtShipment = new \App\Models\Shipment(['status' => 'pending', 'shipped_at' => now()]);
        $this->assertFalse($buildOrder(OrderStatus::PACKED, FulfillmentStatus::PARTIALLY_FULFILLED, [$shippedAtShipment])['canCancel']);

        // 4-7. PACKED with dispatched shipment statuses
        foreach (['picked_up', 'in_transit', 'out_for_delivery', 'delivered'] as $shipmentStatus) {
            $shipment = new \App\Models\Shipment(['status' => $shipmentStatus, 'shipped_at' => null]);
            $this->assertFalse(
                $buildOrder(OrderStatus::PACKED, FulfillmentStatus::PARTIALLY_FULFILLED, [$shipment])['canCancel'],
                "Expected canCancel=false when shipment status is {$shipmentStatus}."
            );
        }

        // 8. Normal eligible PLACED order without dispatched shipment
        $this->assertTrue($buildOrder(OrderStatus::PLACED, FulfillmentStatus::UNFULFILLED, [])['canCancel']);

        // 9. Already-cancelled order
        $this->assertFalse($buildOrder(OrderStatus::CANCELLED, FulfillmentStatus::UNFULFILLED, [])['canCancel']);
    }
}
