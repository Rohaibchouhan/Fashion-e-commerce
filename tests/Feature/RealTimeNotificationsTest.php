<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Events\BankTransferVerifiedEvent;
use App\Events\OrderPlacedEvent;
use App\Events\OrderStatusUpdatedEvent;
use App\Events\ReturnStatusUpdatedEvent;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ReturnRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RealTimeNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function createUserWithRole(?string $roleSlug = null): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        if ($roleSlug) {
            $role = Role::where('slug', $roleSlug)->firstOrFail();
            $user->roles()->sync([$role->id]);
        }

        return $user;
    }

    protected function createOrderForCustomer(User $customer): Order
    {
        return Order::create([
            'order_number' => 'WD-NTF-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'subtotal' => 95.00,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 95.00,
            'shipping_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Stripe',
        ]);
    }

    public function test_notification_persistence_ownership_read_states_and_pagination(): void
    {
        $service = app(NotificationService::class);

        $alice = $this->createUserWithRole();
        $bob = $this->createUserWithRole();

        $service->sendCustomerNotification($alice, 'Order 1', 'First alert', '/account/orders/1', 'order_update');
        $service->sendCustomerNotification($alice, 'Order 2', 'Second alert', '/account/orders/2', 'order_update');
        $service->sendCustomerNotification($alice, 'Order 3', 'Third alert', '/account/orders/3', 'order_update');
        $service->sendCustomerNotification($bob, 'Bob Order', 'Only for Bob', '/account/orders/4', 'order_update');

        // Unauthenticated requests are rejected
        $this->getJson('/api/v1/notifications')->assertStatus(401);

        // Alice sees only her 3 notifications, paginated cleanly
        Sanctum::actingAs($alice);
        $page1 = $this->getJson('/api/v1/notifications?per_page=2&page=1');
        $page1->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.unread_count', 3)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/v1/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 3);

        $aliceNotifId = $page1->json('data.0.id');
        $bobNotifId = $bob->notifications()->firstOrFail()->id;

        // Alice cannot mark Bob's notification as read
        $this->postJson("/api/v1/notifications/{$bobNotifId}/read")->assertStatus(404);
        $this->assertNull($bob->notifications()->firstOrFail()->read_at);

        // Alice marks 1 of her notifications as read
        $this->postJson("/api/v1/notifications/{$aliceNotifId}/read")
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // Mark all as read affects only Alice, not Bob
        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $alice->unreadNotifications()->count());
        $this->assertSame(1, $bob->unreadNotifications()->count());
    }

    public function test_deduplication_prevents_duplicate_notifications_on_retry(): void
    {
        $service = app(NotificationService::class);
        $customer = $this->createUserWithRole();

        $first = $service->sendCustomerNotification(
            $customer,
            'Order Confirmed',
            'First delivery',
            '/account/orders/1',
            'order_update',
            ['order_id' => 1],
            'order_placed:1'
        );

        $retry = $service->sendCustomerNotification(
            $customer,
            'Order Confirmed',
            'Retry delivery',
            '/account/orders/1',
            'order_update',
            ['order_id' => 1],
            'order_placed:1'
        );

        $this->assertTrue($first);
        $this->assertFalse($retry);
        $this->assertSame(1, $customer->notifications()->count());
    }

    public function test_order_return_and_bank_transfer_events_create_persistent_notifications(): void
    {
        Mail::fake();

        $customer = $this->createUserWithRole();
        $order = $this->createOrderForCustomer($customer);

        // 1. OrderPlacedEvent
        event(new OrderPlacedEvent($order));
        $this->assertSame(1, $customer->notifications()->count());

        // 2. OrderStatusUpdatedEvent
        $order->update(['status' => OrderStatus::PROCESSING]);
        event(new OrderStatusUpdatedEvent($order->fresh(), OrderStatus::PLACED->value, OrderStatus::PROCESSING->value, 'NYC Hub'));
        $this->assertSame(2, $customer->notifications()->count());

        // 3. ReturnStatusUpdatedEvent
        $returnRequest = ReturnRequest::create([
            'rma_number' => 'RMA-' . Str::upper(Str::random(6)),
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'reason' => 'Size mismatch',
            'status' => ReturnStatus::APPROVED,
            'refund_amount' => 95.00,
        ]);
        event(new ReturnStatusUpdatedEvent($returnRequest, ReturnStatus::REQUESTED->value, ReturnStatus::APPROVED->value));
        $this->assertSame(3, $customer->notifications()->count());

        // 4. BankTransferVerifiedEvent
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'bank',
            'provider' => 'bank',
            'environment' => 'test',
            'is_test' => true,
            'transaction_id' => 'BT-' . $order->order_number,
            'amount' => 95.00,
            'currency' => 'USD',
            'status' => PaymentStatus::PAID,
        ]);
        event(new BankTransferVerifiedEvent($order, $payment, 'approved', 10, null, true));
        $this->assertSame(4, $customer->notifications()->count());
    }

    public function test_notification_only_fires_after_database_commit(): void
    {
        $service = app(NotificationService::class);
        $customer = $this->createUserWithRole();

        // Rolled back transaction must NOT persist
        try {
            DB::transaction(function () use ($service, $customer) {
                $service->sendCustomerNotification($customer, 'Rolled Back', 'Should not exist', null, 'info');
                throw new \RuntimeException('Simulated rollback');
            });
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(0, $customer->notifications()->count());

        // Committed transaction persists
        DB::transaction(function () use ($service, $customer) {
            $service->sendCustomerNotification($customer, 'Committed', 'Should exist', null, 'info');
        });

        $this->assertSame(1, $customer->notifications()->count());
    }
}
