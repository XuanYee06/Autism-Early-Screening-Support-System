<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email verification link sent after registration. */
class VerifyEmailMail extends Mailable
{
    public function __construct(public User $user, public string $link)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Verify your email address for AESSS'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify', with: ['user' => $this->user, 'link' => $this->link]);
    }
}
