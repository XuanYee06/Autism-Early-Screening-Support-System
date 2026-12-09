<?php
// AESSS diagnostics. Run through diagnose.bat. Secrets are masked.
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$email  = strtolower(trim($argv[1] ?? ''));
$sendTo = trim($argv[2] ?? '');

function line(string $k, $v): void { echo str_pad($k, 30) . $v . PHP_EOL; }
function mask($s): string { $s = (string) $s; return $s === '' ? '(EMPTY)' : substr($s, 0, 3) . '*** (' . strlen($s) . ' chars)'; }

echo PHP_EOL . '=== AESSS diagnostics ===' . PHP_EOL;
line('PHP', PHP_VERSION);
line('Laravel', app()->version());
line('Project folder', __DIR__);
line('APP_ENV', app()->environment());
line('APP_URL', config('app.url'));
line('Database', config('database.default'));
line('JWT secret', strlen((string) config('aesss.jwt_secret')) . ' chars (needs 32 or more)');

echo PHP_EOL . '--- Mail ---' . PHP_EOL;
line('MAIL_MAILER', config('mail.default'));
$smtp = config('mail.mailers.smtp') ?? [];
line('SMTP host:port', ($smtp['host'] ?? '') . ':' . ($smtp['port'] ?? ''));
line('SMTP username', mask($smtp['username'] ?? ''));
line('SMTP password', mask($smtp['password'] ?? ''));
line('From address', config('mail.from.address'));
$u = strtolower(trim((string) ($smtp['username'] ?? '')));
$real = !in_array(config('mail.default'), ['log', 'array'], true)
    && !in_array($u, ['', 'null', 'youraddress@gmail.com', 'yourname@gmail.com'], true)
    && trim((string) ($smtp['password'] ?? '')) !== '' && strtolower((string) $smtp['password']) !== 'null';
line('Can send real email?', $real ? 'yes' : 'NO (reset link will be shown on the page instead)');

echo PHP_EOL . '--- Google sign-in ---' . PHP_EOL;
line('GOOGLE_CLIENT_ID', mask(config('services.google.client_id')));
line('GOOGLE_CLIENT_SECRET', mask(config('services.google.client_secret')));
line('Redirect URI (add in Google)', config('services.google.redirect'));

echo PHP_EOL . '--- Code and data ---' . PHP_EOL;
$src = file_get_contents(__DIR__ . '/app/Http/Controllers/AuthController.php');
line('Reset-link patch applied', str_contains($src, 'Local testing mode') ? 'yes' : 'NO');
try {
    line('Accounts in database', \App\Models\User::count());
    if ($email !== '') {
        line('Account for that email', \App\Models\User::where('email', $email)->exists() ? 'EXISTS' : 'NOT FOUND (register it first)');
    }
} catch (Throwable $e) {
    line('Database error', $e->getMessage());
}

if ($sendTo !== '') {
    echo PHP_EOL . '--- Sending a test email to ' . $sendTo . ' ---' . PHP_EOL;
    try {
        Illuminate\Support\Facades\Mail::raw('This is an AESSS test email.', function ($m) use ($sendTo) {
            $m->to($sendTo)->subject('AESSS test email');
        });
        if (config('mail.default') === 'log') {
            echo 'Mailer is "log": the email was only written to storage/logs/laravel.log, nothing was delivered.' . PHP_EOL;
        } else {
            echo 'SENT OK. Check the inbox and the Spam folder of ' . $sendTo . PHP_EOL;
        }
    } catch (Throwable $e) {
        echo 'MAIL ERROR: ' . get_class($e) . PHP_EOL . $e->getMessage() . PHP_EOL;
    }
}
echo PHP_EOL;
