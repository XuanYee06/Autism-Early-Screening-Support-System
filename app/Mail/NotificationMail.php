<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email copy of a parent notification, so the parent sees it without logging in. */
class NotificationMail extends Mailable
{
    public function __construct(public Notification $notification)
    {
    }

    public function envelope(): Envelope
    {
        $prefix = $this->notification->urgencyLevel() === Notification::URGENT ? '[' . __('Urgent') . '] ' : '';

        return new Envelope(subject: $prefix . 'AESSS: ' . $this->notification->title());
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: ['n' => $this->notification]);
    }
}
