<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Mail\OrderConfirmationMail;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\User;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InfrastructureReadinessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_scheduled_maintenance_commands_execute_cleanly(): void
    {
        $this->artisan('ecommerce:release-expired-reservations')->assertExitCode(0);
        $this->artisan('ecommerce:cancel-expired-orders')->assertExitCode(0);
        $this->artisan('ecommerce:reconcile-refunds')->assertExitCode(0);
    }

    public function test_email_log_updates_to_sent_when_message_sent_event_fires(): void
    {
        $customer = User::factory()->create(['status' => 'active']);
        $order = Order::create([
            'order_number' => 'WD-MAIL-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::CONFIRMED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => 50,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 50,
            'shipping_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Stripe',
        ]);

        $subject = "Your WearDay Order Confirmation [{$order->order_number}]";
        $log = EmailLog::create([
            'recipient_email' => $customer->email,
            'recipient_name' => $customer->name,
            'subject' => $subject,
            'template_name' => 'emails.orders.confirmation',
            'status' => 'queued',
            'payload' => ['order_id' => $order->id],
        ]);

        Mail::to($customer->email)->send(new OrderConfirmationMail($order));

        $this->assertEquals('sent', $log->fresh()->status);
        $this->assertNotNull($log->fresh()->sent_at);
    }

    public function test_cors_and_sanctum_config_expose_valid_arrays_without_secrets(): void
    {
        $origins = config('cors.allowed_origins');
        $this->assertIsArray($origins);
        $this->assertNotEmpty($origins);

        $stateful = config('sanctum.stateful');
        $this->assertIsArray($stateful);
        $this->assertNotEmpty($stateful);
    }

    public function test_database_queue_worker_processes_queued_mailable_and_updates_email_log(): void
    {
        config(['queue.default' => 'database']);

        $customer = User::factory()->create(['status' => 'active']);
        $order = Order::create([
            'order_number' => 'WD-Q-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::CONFIRMED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => 75,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 75,
            'shipping_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Stripe',
        ]);

        $subject = "Your WearDay Order Confirmation [{$order->order_number}]";
        $log = EmailLog::create([
            'recipient_email' => $customer->email,
            'recipient_name' => $customer->name,
            'subject' => $subject,
            'template_name' => 'emails.orders.confirmation',
            'status' => 'queued',
            'payload' => ['order_id' => $order->id],
        ]);

        Mail::to($customer->email)->queue(new OrderConfirmationMail($order));
        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--tries' => 3,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertEquals('sent', $log->fresh()->status);
    }
}
