<?php

namespace App\Mail;

use App\Mail\Concerns\HardenedQueuedMailable;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, HardenedQueuedMailable;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->contactMessage->email],
            subject: "[WearDay Contact] {$this->contactMessage->ticket_number} - {$this->contactMessage->topic}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact.notification',
        );
    }
}
