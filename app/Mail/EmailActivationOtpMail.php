<?php

namespace App\Mail;

use App\Mail\Concerns\HardenedQueuedMailable;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailActivationOtpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, HardenedQueuedMailable;

    public function __construct(
        public User $user,
        public string $otp,
        public int $expiryMinutes = 15
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify Your WearDay Account',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.activation-otp',
        );
    }
}
