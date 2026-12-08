<?php

namespace App\Listeners;

use App\Events\ReturnStatusUpdatedEvent;
use App\Mail\ReturnStatusUpdateMail;
use App\Models\EmailLog;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReturnStatusNotificationListener implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public array $backoff = [10, 30, 60];

    public function handle(ReturnStatusUpdatedEvent $event): void
    {
        $returnRequest = $event->returnRequest;
        $user = $returnRequest->user;
        if (! $user) {
            return;
        }

        // Queue email update
        Mail::to($user->email)->queue(new ReturnStatusUpdateMail($returnRequest, $event->newStatus));

        EmailLog::create([
            'recipient_email' => $user->email,
            'recipient_name' => $user->name,
            'subject' => "WearDay Return #{$returnRequest->rma_number}: {$returnRequest->status->label()}",
            'template_name' => 'emails.returns.status-update',
            'status' => 'queued',
            'payload' => [
                'return_id' => $returnRequest->id,
                'status' => $event->newStatus,
            ],
            'sent_at' => now(),
        ]);
    }

    public function failed(ReturnStatusUpdatedEvent $event, Throwable $exception): void
    {
        Log::error('SendReturnStatusNotificationListener failed permanently.', [
            'return_id' => $event->returnRequest->id ?? null,
            'status' => $event->newStatus,
            'error_class' => $exception::class,
        ]);
    }
}

