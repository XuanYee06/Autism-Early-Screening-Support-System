<?php

return [
    // ---------------------------------------------------------------- P001
    // Secret used to sign the JWT session token. Generate one with:
    //   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    'jwt_secret' => env('JWT_SECRET'),

    // Session ends after this many minutes without a request (Section 2.5).
    'session_minutes' => (int) env('AESSS_SESSION_MINUTES', 60),

    // Set to true in production (HTTPS) so the token cookie is only sent over HTTPS.
    'secure_cookie' => (bool) env('AESSS_SECURE_COOKIE', false),

    // Tables of other subsystems that point to children.childID. A child that
    // already has rows in any of them cannot be deleted (Figure 6.2.1.9).
    'child_record_tables' => ['screening_tests', 'screening_results', 'communication_logs'],

    // ---------------------------------------------------------------- P002
    // Age range for the M-CHAT-R, used by ScreeningController::isAgeEligible()
    // (Table 4.12 and Section 5.2.3 say 16 to 30 months; US003 says 18 to 24).
    'mchat_min_months' => (int) env('AESSS_MCHAT_MIN_MONTHS', 18),
    'mchat_max_months' => (int) env('AESSS_MCHAT_MAX_MONTHS', 24),

    // ---------------------------------------------------------------- P003
    // Categories of the AAC visual board, in the order of the tabs.
    'card_categories' => ['Basic Needs', 'Feelings', 'Actions', 'People', 'Food & Drinks', 'Places'],

    // Storage disk for uploaded picture cards. "public" for local testing;
    // set AESSS_CARD_DISK=s3 (and the AWS_* keys) for cloud storage.
    'card_disk' => env('AESSS_CARD_DISK', 'public'),
    'card_max_kb' => 2048,

    // Child Mode: cards that send the parent a notification when the child taps them,
    // and the shortest time (minutes) between two alerts for the same child.
    'kid_urgent_cards' => ['Help', 'Hurt'],
    'kid_alert_minutes' => (int) env('AESSS_KID_ALERT_MINUTES', 10),

    // ---------------------------------------------------------------- P004
    // A Medium/High result gets one reminder at once (UC08). The scheduler
    // (php artisan aesss:follow-up-reminders) sends another one every
    // `follow_up_days` days, up to `max_follow_ups` reminders in total.
    'follow_up_days' => (int) env('AESSS_FOLLOW_UP_DAYS', 14),
    'max_follow_ups' => (int) env('AESSS_MAX_FOLLOW_UPS', 3),

    // Email verification after registration. The link is valid for `verify_hours` hours.
    // With require_verified_email=true, parents must verify before they can log in;
    // otherwise they can log in and see a reminder until they verify.
    'verify_hours' => (int) env('AESSS_VERIFY_HOURS', 48),
    'require_verified_email' => (bool) env('AESSS_REQUIRE_VERIFIED_EMAIL', false),
];
