<?php

namespace App\Support;

/** Whether the app can send email with the current .env settings. */
class MailStatus
{
    /** True when email can really be delivered: not "log"/"array", and SMTP has a real account and password. */
    public static function canDeliver(): bool
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            return false;
        }

        if ($mailer === 'smtp') {
            $user = strtolower(trim((string) config('mail.mailers.smtp.username')));
            $pass = trim((string) config('mail.mailers.smtp.password'));
            $placeholders = ['', 'null', 'youraddress@gmail.com', 'your-real-address@gmail.com', 'yourname@gmail.com'];
            if (in_array($user, $placeholders, true) || $pass === '' || strtolower($pass) === 'null') {
                return false;
            }
        }

        return true;
    }

    /** True when sending will not fail: real delivery, or a log/array mailer used for testing. */
    public static function canSend(): bool
    {
        return self::canDeliver() || in_array((string) config('mail.default'), ['log', 'array'], true);
    }
}
