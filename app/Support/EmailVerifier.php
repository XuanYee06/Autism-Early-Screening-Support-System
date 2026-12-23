<?php

namespace App\Support;

use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/** Email verification after registration: a signed link that expires after `verify_hours`. */
class EmailVerifier
{
    public function link(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours((int) config('aesss.verify_hours', 48)),
            ['id' => $user->userID, 'hash' => sha1(strtolower((string) $user->email))]
        );
    }

    public function hashMatches(User $user, string $hash): bool
    {
        return hash_equals(sha1(strtolower((string) $user->email)), $hash);
    }

    /**
     * Sends the link. Returns "sent", "failed" or "local" (email is not set up and
     * the app runs locally: the caller shows the link on the page instead).
     */
    public function send(User $user): string
    {
        if (! MailStatus::canDeliver() && app()->environment('local')) {
            return 'local';
        }

        try {
            Mail::to($user->email)->send(new VerifyEmailMail($user, $this->link($user)));

            return 'sent';
        } catch (\Throwable $e) {
            Log::warning('Verification email could not be sent', ['userID' => $user->userID, 'error' => $e->getMessage()]);

            return 'failed';
        }
    }
}
