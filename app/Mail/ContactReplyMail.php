<?php

namespace App\Mail;

use App\Mail\Concerns\HardenedQueuedMailable;
use App\Models\ContactReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactReplyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, HardenedQueuedMailable;

    public function __construct(
        public string $ticketNumber,
        public string $customerName,
        public string $replySubject,
        public string $replyBody,
        public string $originalMessage,
        public ?int $contactReplyId = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[WearDay Support] {$this->ticketNumber} - {$this->replySubject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact.reply',
        );
    }

    protected function onPermanentFailure(\Throwable $exception): void
    {
        if ($this->contactReplyId) {
            ContactReply::where('id', $this->contactReplyId)->update([
                'delivery_status' => 'failed',
                'error_message' => 'Email delivery failed after queue retries.',
            ]);
        }
    }
}
