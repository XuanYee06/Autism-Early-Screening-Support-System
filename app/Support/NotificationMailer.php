<?php

namespace App\Support;

use App\Mail\NotificationMail;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails a parent notification to the parent's verified address, following the
 * parent's notification preferences. Never throws: the in-app notification is
 * already saved, so a mail problem is only logged.
 */
class NotificationMailer
{
    /** True if an email was sent. */
    public function send(Notification $notification): bool
    {
        try {
            $parent = $notification->parent;
            if ($parent === null || empty($parent->email) || ! $parent->hasRole('PARENT') || ! $parent->isEmailVerified()) {
                return false;
            }
            if (! $parent->wantsEmailFor($notification->category(), $notification->urgencyLevel())) {
                return false;
            }
            if (! MailStatus::canSend()) {
                return false;
            }

            Mail::to($parent->email)->send(new NotificationMail($notification));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Notification email could not be sent', ['notificationID' => $notification->notificationID, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
