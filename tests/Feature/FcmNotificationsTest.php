<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Events\BankTransferSubmittedEvent;
use App\Events\OrderPlacedEvent;
use App\Events\OrderStatusUpdatedEvent;
use App\Events\PaymentOutcomeEvent;
use App\Events\ReturnStatusUpdatedEvent;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdateMail;
use App\Mail\ReturnStatusUpdateMail;
use App\Models\BankTransferProof;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PushToken;
use App\Models\ReturnRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FcmNotificationsTest extends TestCase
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

    public function test_customer_and_admin_notification_audiences_are_strictly_isolated(): void
    {
        $service = app(NotificationService::class);
        $customer = $this->createUserWithRole('customer');
        $orderManager = $this->createUserWithRole('order_manager');
        $inventoryManager = $this->createUserWithRole('inventory_manager');

        $service->sendCustomerNotification($customer, 'Customer Order', 'Only customer', '/account/orders/1', 'order_update');
        $service->sendAdminNotification(['orders.view'], 'Admin New Order', 'Only order admins', '/admin/orders/1', 'order_update');

        // Customer API sees only customer notifications
        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Customer Order');

        // Customer cannot access admin notifications
        $this->get('/admin/notifications')->assertStatus(403);

        // Order manager receives admin order notification; inventory manager does not
        $this->actingAs($orderManager)
            ->getJson('/admin/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Admin New Order');

        $this->actingAs($inventoryManager)
            ->getJson('/admin/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_push_token_registration_account_switching_and_logout_cleanup(): void
    {
        $alice = $this->createUserWithRole('customer');
        $bob = $this->createUserWithRole('customer');
        $admin = $this->createUserWithRole('order_manager');
        $sharedBrowserToken = str_repeat('a', 40);

        // Alice registers token
        Sanctum::actingAs($alice);
        $this->postJson('/api/v1/notifications/push-tokens', [
            'token' => $sharedBrowserToken,
            'platform' => 'web',
        ])->assertOk()->assertJsonPath('data.audience', PushToken::AUDIENCE_CUSTOMER);

        $this->assertDatabaseHas('push_tokens', [
            'user_id' => $alice->id,
            'audience' => PushToken::AUDIENCE_CUSTOMER,
            'is_active' => true,
        ]);

        // Bob logs in on same browser and registers same token -> reassigned to Bob
        Sanctum::actingAs($bob);
        $this->postJson('/api/v1/notifications/push-tokens', [
            'token' => $sharedBrowserToken,
            'platform' => 'web',
        ])->assertOk();

        $this->assertSame(1, PushToken::where('token_hash', PushToken::hashToken($sharedBrowserToken))->count());
        $this->assertDatabaseHas('push_tokens', [
            'user_id' => $bob->id,
            'token_hash' => PushToken::hashToken($sharedBrowserToken),
        ]);

        // Alice cannot remove Bob's token
        Sanctum::actingAs($alice);
        $this->deleteJson('/api/v1/notifications/push-tokens', ['token' => $sharedBrowserToken])
            ->assertOk()
            ->assertJsonPath('removed', false);

        // Bob removes his own token on logout
        Sanctum::actingAs($bob);
        $this->deleteJson('/api/v1/notifications/push-tokens', ['token' => $sharedBrowserToken])
            ->assertOk()
            ->assertJsonPath('removed', true);

        // Admin registers admin token via admin route
        $adminToken = str_repeat('b', 40);
        $this->actingAs($admin)
            ->postJson('/admin/notifications/push-tokens', ['token' => $adminToken])
            ->assertOk()
            ->assertJsonPath('data.audience', PushToken::AUDIENCE_ADMIN);
    }

    public function test_unregistered_fcm_token_is_deactivated_on_send(): void
    {
        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'wearday-proj',
            'client_email' => 'svc@wearday-proj.iam.gserviceaccount.com',
            'private_key' => '-----BEGIN PRIVATE KEY-----\nMOCK\n-----END PRIVATE KEY-----',
            'timeout' => 3,
        ]);

        $fcm = new class extends FcmService {
            protected function createSignedJwt(string $clientEmail, string $privateKey): ?string
            {
                return 'mock.jwt.assertion';
            }
        };
        $this->app->instance(FcmService::class, $fcm);

        $user = $this->createUserWithRole('customer');
        $badToken = str_repeat('z', 40);
        app(NotificationService::class)->registerPushToken($user, PushToken::AUDIENCE_CUSTOMER, $badToken);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://fcm.googleapis.com/v1/*' => Http::response([
                'error' => [
                    'code' => 404,
                    'status' => 'NOT_FOUND',
                    'details' => [['errorCode' => 'UNREGISTERED']],
                ],
            ], 404),
        ]);

        $summary = $fcm->sendToUser($user->id, PushToken::AUDIENCE_CUSTOMER, [
            'title' => 'Alert',
            'message' => 'Test',
        ]);

        $this->assertSame(1, $summary['deactivated']);
        $this->assertDatabaseHas('push_tokens', [
            'user_id' => $user->id,
            'token_hash' => PushToken::hashToken($badToken),
            'is_active' => false,
        ]);
    }

    public function test_transactional_emails_and_new_payment_bank_transfer_events_work_together(): void
    {
        Mail::fake();
        $customer = $this->createUserWithRole('customer');
        $paymentAdmin = $this->createUserWithRole('order_manager');
        $supportAdmin = $this->createUserWithRole('customer_support');

        $order = Order::create([
            'order_number' => 'WD-FCM-' . Str::upper(Str::random(5)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'subtotal' => 120.00,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 120.00,
            'shipping_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'stripe',
        ]);

        event(new OrderPlacedEvent($order));
        event(new OrderStatusUpdatedEvent($order, OrderStatus::PLACED->value, OrderStatus::SHIPPED->value));

        $returnReq = ReturnRequest::create([
            'rma_number' => 'RMA-' . Str::upper(Str::random(6)),
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'reason' => 'Wrong size',
            'status' => ReturnStatus::REQUESTED,
            'refund_amount' => 120.00,
        ]);
        event(new ReturnStatusUpdatedEvent($returnReq, null, ReturnStatus::REQUESTED->value));

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'stripe',
            'provider' => 'stripe',
            'environment' => 'test',
            'is_test' => true,
            'transaction_id' => 'TXN-' . Str::random(8),
            'amount' => 120.00,
            'currency' => 'USD',
            'status' => PaymentStatus::FAILED,
        ]);
        event(new PaymentOutcomeEvent($order, $payment, 'failed', 'Card declined'));

        $proof = BankTransferProof::create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'user_id' => $customer->id,
            'transfer_reference' => 'REF-9988',
            'proof_disk' => 'local',
            'proof_path' => 'proofs/test.png',
            'original_mime' => 'image/png',
            'file_size' => 1024,
            'status' => 'pending_review',
        ]);
        event(new BankTransferSubmittedEvent($order, $proof));

        Mail::assertQueued(OrderConfirmationMail::class, 1);
        Mail::assertQueued(OrderStatusUpdateMail::class, 1);
        Mail::assertQueued(ReturnStatusUpdateMail::class, 1);
        $this->assertGreaterThanOrEqual(3, EmailLog::count());

        // Customer has 4 notifications (order placed, order shipped, return requested, payment failed)
        $this->assertSame(4, app(NotificationService::class)->getUnreadCount($customer, PushToken::AUDIENCE_CUSTOMER));
        // Support admin (returns.view) received return requested
        $this->assertGreaterThanOrEqual(1, app(NotificationService::class)->getUnreadCount($supportAdmin, PushToken::AUDIENCE_ADMIN));
        // Order manager (orders.view) received new order
        $this->assertGreaterThanOrEqual(1, app(NotificationService::class)->getUnreadCount($paymentAdmin, PushToken::AUDIENCE_ADMIN));
    }
}
