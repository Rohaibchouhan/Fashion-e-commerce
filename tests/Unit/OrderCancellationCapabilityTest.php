<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Tests\TestCase;

class OrderCancellationCapabilityTest extends TestCase
{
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

    public function test_can_cancel_is_true_only_for_pre_dispatch_statuses(): void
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
        }
    }
}
