<?php

namespace App\Mail;

use App\Mail\Concerns\HardenedQueuedMailable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterSubscriptionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, HardenedQueuedMailable;

    public function __construct(
        public string $subscriberEmail,
        public string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to the WearDay Newsletter',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter.subscribed',
        );
    }
}
