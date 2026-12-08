<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Events\OrderPlacedEvent;
use App\Listeners\SendOrderConfirmationListener;
use App\Listeners\SendOrderStatusNotificationListener;
use App\Listeners\SendReturnStatusNotificationListener;
use App\Mail\AccountSetupMail;
use App\Mail\ContactMessageNotificationMail;
use App\Mail\ContactReplyMail;
use App\Mail\EmailActivationOtpMail;
use App\Mail\NewsletterSubscriptionMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdateMail;
use App\Mail\ReturnStatusUpdateMail;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;

class QueueAndEmailHardeningTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_all_mailables_implement_should_queue_with_retries_timeout_and_backoff(): void
    {
        $user = new User(['name' => 'Test', 'email' => 'test@example.com']);
        $order = new Order(['order_number' => 'WD-10001']);
        $returnRequest = new ReturnRequest(['rma_number' => 'RMA-10001']);
        $contact = new ContactMessage(['ticket_number' => 'TKT-1', 'name' => 'A', 'email' => 'a@b.com', 'topic' => 'order', 'message' => 'hi']);

        $mailables = [
            new AccountSetupMail($user, 'token'),
            new ContactMessageNotificationMail($contact),
            new ContactReplyMail('TKT-1', 'Alice', 'Subject', 'Body', 'Orig', 1),
            new EmailActivationOtpMail($user, '123456', 15),
            new NewsletterSubscriptionMail('a@b.com', 'https://wearday.com/unsubscribe?token=abc'),
            new OrderConfirmationMail($order),
            new OrderStatusUpdateMail($order, 'confirmed', 'NY'),
            new ReturnStatusUpdateMail($returnRequest, 'approved'),
        ];

        foreach ($mailables as $mailable) {
            $this->assertInstanceOf(ShouldQueue::class, $mailable);
            $this->assertSame(3, $mailable->tries, $mailable::class . ' must set $tries = 3');
            $this->assertSame(30, $mailable->timeout, $mailable::class . ' must set $timeout = 30');
            $this->assertTrue($mailable->failOnTimeout, $mailable::class . ' must set $failOnTimeout = true');
            $this->assertSame([10, 30, 60], $mailable->backoff(), $mailable::class . ' must set backoff [10, 30, 60]');
        }
    }

    public function test_all_notification_listeners_have_retry_timeout_and_backoff(): void
    {
        $listeners = [
            new SendOrderConfirmationListener(),
            new SendOrderStatusNotificationListener(),
            new SendReturnStatusNotificationListener(),
        ];

        foreach ($listeners as $listener) {
            $this->assertInstanceOf(ShouldQueue::class, $listener);
            $this->assertSame(3, $listener->tries);
            $this->assertSame(30, $listener->timeout);
            $this->assertTrue($listener->failOnTimeout);
            $this->assertSame([10, 30, 60], $listener->backoff);
        }
    }

    #[RunInSeparateProcess]
    public function test_order_confirmation_listener_is_idempotent_on_retry(): void
    {
        Mail::fake();

        $customer = new User(['name' => 'Alice', 'email' => 'alice@example.com']);
        $order = new Order(['order_number' => 'WD-999', 'total' => 99.00]);
        $order->id = 999;
        $order->setRelation('customer', $customer);

        $emailLogAlias = Mockery::mock('alias:App\Models\EmailLog');
        $query = Mockery::mock();
        $query->shouldReceive('where')->with('payload->order_id', 999)->once()->andReturnSelf();
        $query->shouldReceive('whereIn')->with('status', ['queued', 'sent'])->once()->andReturnSelf();
        $query->shouldReceive('exists')->once()->andReturn(true);
        $emailLogAlias->shouldReceive('where')->with('template_name', 'emails.orders.confirmation')->once()->andReturn($query);

        $listener = new SendOrderConfirmationListener();
        $listener->handle(new OrderPlacedEvent($order, false, null));

        Mail::assertNothingQueued();
        $this->addToAssertionCount(1);
    }

    #[RunInSeparateProcess]
    public function test_contact_reply_mail_permanent_failure_updates_reply_and_sanitizes_log(): void
    {
        $replyAlias = Mockery::mock('alias:App\Models\ContactReply');
        $query = Mockery::mock();
        $query->shouldReceive('update')
            ->once()
            ->with([
                'delivery_status' => 'failed',
                'error_message' => 'Email delivery failed after queue retries.',
            ])
            ->andReturn(1);
        $replyAlias->shouldReceive('where')->with('id', 55)->once()->andReturn($query);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context) {
                $serialized = json_encode($context);

                return str_contains($message, 'failed permanently')
                    && ($context['mailable'] ?? '') === ContactReplyMail::class
                    && !str_contains($serialized, 'super_secret_smtp_pass');
            });

        $mail = new ContactReplyMail('TKT-1', 'Alice', 'Subj', 'Body', 'Orig', 55);
        $mail->failed(new RuntimeException('SMTP auth failed with super_secret_smtp_pass'));

        $this->assertSame(55, $mail->contactReplyId);
    }

    public function test_console_schedule_includes_bounded_queue_work_and_push_outbox(): void
    {
        $schedule = $this->app->make(Schedule::class);
        $events = collect($schedule->events())->map(fn ($e) => $e->command ?? '')->implode("\n");

        $this->assertStringContainsString('queue:work --stop-when-empty --tries=3 --timeout=30 --max-time=50', $events);
        $this->assertStringContainsString('notifications:process-push-outbox --limit=50', $events);
    }
}
