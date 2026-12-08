<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdatedEvent;
use App\Mail\OrderStatusUpdateMail;
use App\Models\EmailLog;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderStatusNotificationListener implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public array $backoff = [10, 30, 60];

    public function handle(OrderStatusUpdatedEvent $event): void
    {
        $order = $event->order;
        $customer = $order->customer;
        if (! $customer) {
            return;
        }

        // Queue status email update
        Mail::to($customer->email)->queue(new OrderStatusUpdateMail($order, $event->newStatus, $event->location));

        EmailLog::create([
            'recipient_email' => $customer->email,
            'recipient_name' => $customer->name,
            'subject' => "Update on WearDay Order #{$order->order_number}: {$order->status->label()}",
            'template_name' => 'emails.orders.status-update',
            'status' => 'queued',
            'payload' => [
                'order_id' => $order->id,
                'status' => $event->newStatus,
                'location' => $event->location,
            ],
            'sent_at' => now(),
        ]);
    }

    public function failed(OrderStatusUpdatedEvent $event, Throwable $exception): void
    {
        Log::error('SendOrderStatusNotificationListener failed permanently.', [
            'order_id' => $event->order->id ?? null,
            'status' => $event->newStatus,
            'error_class' => $exception::class,
        ]);
    }
}

