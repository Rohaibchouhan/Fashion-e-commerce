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

class AccountSetupMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, HardenedQueuedMailable;

    public function __construct(
        public User $user,
        public ?string $activationToken
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to WearDay — Set Your Password"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.account-setup',
        );
    }
}

