<?php

namespace App\Http\Controllers;

use App\DataAccess\UserDA;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Domain Layer – <<controller>> AuthController (P001 User Management, UC01 / US001)
 *
 * Registration, login, Sign in with Google, password reset and logout.
 * A successful login issues a signed JWT stored in an HttpOnly cookie.
 */
class AuthController extends Controller
{
    public const TOKEN_COOKIE = 'aesss_token';
    public const PASSWORD_MESSAGE = 'Password must be at least 8 characters long with letters and numbers';

    public function __construct(private UserDA $userDA)
    {
    }

    // ---------------------------------------------------------------- pages

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    // ------------------------------------------------------- registration

    /** US001 main flow step 2 (first-time parent). NGO staff accounts are created by the NGO. */
    public function registerUser(Request $request): RedirectResponse
    {
        $details = $request->only(['PFName', 'PLName', 'email', 'password', 'password_confirmation', 'phoneNo']);

        $errors = $this->validateDetails($details);
        if ($errors->isNotEmpty()) {
            return back()->withErrors($errors)->withInput($request->except('password', 'password_confirmation'));
        }

        if ($this->checkDuplicateEmail($details['email'])) {
            // US001 E1
            return back()
                ->withErrors(['email' => __('An account with this email address already exists')])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user = new User([
            'PFName' => trim($details['PFName']),
            'PLName' => trim($details['PLName']),
            'email' => strtolower(trim($details['email'])),
            'phoneNo' => trim($details['phoneNo']),
            'role' => User::ROLE_PARENT,
            'accRegistrationDetails' => now(),
        ]);
        $user->setPassword($details['password']);
        $this->userDA->insertUser($user);

        // Email verification after registration.
        return app(EmailVerificationController::class)->sendAndRespond(
            $user,
            redirect()->route('login'),
            __('Account created.')
        );
    }

    /** Returns the validation errors; an empty bag means the details are valid. */
    private function validateDetails(array $details): MessageBag
    {
        $validator = Validator::make($details, [
            'PFName' => ['required', 'string', 'max:50'],
            'PLName' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
            'phoneNo' => ['required', 'regex:/^(\+?6?01)[0-9]-?[0-9]{7,8}$/'],
        ], [
            'required' => __('This field is required'),
            'email.email' => __('Please enter a valid email address'),
            'password.min' => __(self::PASSWORD_MESSAGE),          // US001 E2
            'password.regex' => __(self::PASSWORD_MESSAGE),
            'password.confirmed' => __('The two passwords do not match'),
            'phoneNo.regex' => __('Please enter a valid Malaysian mobile number, e.g. 012-3456789'),
        ]);

        return $validator->errors();
    }

    private function checkDuplicateEmail(string $email): bool
    {
        return $this->userDA->findByEmail($email) !== null;
    }

    // -------------------------------------------------------------- login

    /** US001 main flow step 3. Messages follow E3 in Section 2.4. */
    public function login(Request $request): RedirectResponse
    {
        // The form sends NGO_STAFF while the stored role is NGO_Staff: compare in upper case.
        if ($request->filled('role')) {
            $request->merge(['role' => strtoupper((string) $request->input('role'))]);
        }

        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'role' => ['nullable', 'in:' . strtoupper(User::ROLE_PARENT) . ',' . strtoupper(User::ROLE_NGO_STAFF)],
        ], ['required' => __('This field is required'), 'role.in' => __('Please select Parent or NGO Staff.')]);

        $user = $this->userDA->findByEmail($request->input('email'));
        if ($user === null) {
            return back()->withErrors(['email' => __('Invalid email')])->onlyInput('email');
        }

        if (! $user->authenticate($request->input('password'))) {
            return back()->withErrors(['password' => __('Invalid password')])->onlyInput('email');
        }

        // "I am a" selector on the Login page (Figure 6.2.1.2). The portal is still
        // decided by the stored role; the selector only catches a wrong choice.
        $selected = $request->input('role');
        if ($selected !== null && ! $user->hasRole($selected)) {
            $label = $user->hasRole(User::ROLE_NGO_STAFF) ? 'NGO Staff' : 'Parent';

            return back()->withErrors(['role' => "This account is registered as {$label}. Please select {$label} and log in again."])
                ->withInput($request->only('email', 'role'));
        }

        // Optional (AESSS_REQUIRE_VERIFIED_EMAIL=true): parents must verify their email first.
        if (config('aesss.require_verified_email') && $user->hasRole(User::ROLE_PARENT) && ! $user->isEmailVerified()) {
            return app(EmailVerificationController::class)->sendAndRespond(
                $user,
                back()->withInput($request->only('email', 'role'))
                    ->withErrors(['email' => __('Please verify your email address before logging in.')])
            );
        }

        return $this->redirectToDashboard($user);
    }

    /** US001 A1: send the user to Google's consent screen (OAuth 2.0). */
    public function loginWithGoogle(Request $request): RedirectResponse
    {
        // Google returns to APP_URL (http://127.0.0.1:8000). If the user opened the site as
        // http://localhost:8000, the session cookie that holds the OAuth "state" is not sent
        // back and Socialite throws InvalidStateException. Start on the APP_URL host instead.
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '' && parse_url($appUrl, PHP_URL_PATH) === null
            && strcasecmp($request->getSchemeAndHttpHost(), $appUrl) !== 0) {
            return redirect()->away($appUrl . '/auth/google');
        }

        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'email' => __('Google sign-in is not set up yet. Run configure.bat and enter your Google Client ID and Client secret.'),
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    /** US001 A1: Google returns here. New users are registered as Parents. */
    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            return redirect()->route('login')->withErrors([
                'email' => __('Google sign-in timed out or was started from a different address. Please click "Sign in with Google" again.'),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $reason = config('app.debug') ? ' (' . $e->getMessage() . ')' : '';

            return redirect()->route('login')->withErrors(['email' => __('Google sign-in failed. Please try again.') . $reason]);
        }

        $user = $this->userDA->findByEmail($googleUser->getEmail());
        if ($user === null) {
            // Google gives a given name and a family name; fall back to splitting the display name.
            $first = trim((string) ($googleUser->user['given_name'] ?? ''));
            $last = trim((string) ($googleUser->user['family_name'] ?? ''));
            if ($first === '') {
                $parts = preg_split('/\s+/', trim((string) $googleUser->getName()), 2);
                $first = $parts[0] ?? '';
                $last = $last !== '' ? $last : ($parts[1] ?? '');
            }

            $user = new User([
                'PFName' => $first !== '' ? $first : $googleUser->getEmail(),
                'PLName' => $last,
                'email' => strtolower($googleUser->getEmail()),
                'role' => User::ROLE_PARENT,
                'accRegistrationDetails' => now(),
                'emailVerifiedAt' => now(),      // Google has already verified the address
            ]);
            $this->userDA->insertUser($user);   // no local password
        } elseif (! $user->isEmailVerified()) {
            $user->markEmailAsVerified();         // signing in with Google proves the address
            $user->save();
        }

        return $this->redirectToDashboard($user);
    }

    // ----------------------------------------------------- password reset

    /** US001 A2. The same message is shown whether or not the email exists. */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], ['required' => __('This field is required')]);

        $email = strtolower($request->input('email'));

        // Local testing and no working mail account yet: nothing can be emailed, so show the link on the page.
        if (! $this->mailIsConfigured() && app()->environment('local')) {
            $devLink = null;

            $status = Password::sendResetLink(['email' => $email], function ($user, $token) use (&$devLink, $email) {
                $devLink = route('password.reset', ['token' => $token, 'email' => $email]);
            });

            if ($devLink) {
                return back()
                    ->with('success', __('Local testing mode: email is not set up, so no email was sent. Use the link below to reset your password.'))
                    ->with('dev_link', $devLink);
            }

            if ($status === Password::RESET_THROTTLED) {
                return back()->withErrors(['email' => __('Please wait 60 seconds before requesting another link.')]);
            }

            return back()->withErrors(['email' => __('No account found for this email (this hint is shown in local testing mode only).')]);
        }

        // Real email. The same message is shown whether or not the email exists.
        try {
            Password::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => __('The reset email could not be sent. ') . (config('app.debug') ? $e->getMessage() : 'Please try again later.')]);
        }

        return back()->with('success', __('If this email is registered, a reset link has been sent.'));
    }

    /** True when the mailer can really deliver email: not "log", and SMTP has a real account and password. */
    private function mailIsConfigured(): bool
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

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
        ], [
            'required' => __('This field is required'),
            'password.min' => __(self::PASSWORD_MESSAGE),
            'password.regex' => __(self::PASSWORD_MESSAGE),
            'password.confirmed' => __('The two passwords do not match'),
        ]);

        $status = Password::reset(
            [
                'email' => strtolower($request->input('email')),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password) {
                $this->userDA->updatePassword($user, $password);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', __('Password updated. Please log in.'));
        }

        return back()->withErrors(['email' => __('This reset link is invalid or has expired.')]);
    }

    // ------------------------------------------------------------- logout

    public function logout(): RedirectResponse
    {
        return redirect()->route('login')
            ->withoutCookie(self::TOKEN_COOKIE)
            ->with('success', __('You have been logged out.'));
    }

    // ---------------------------------------------------------------- JWT

    /** Signed token carrying userID and role; expires after the inactivity window. */
    public static function generateJWT(int $userID, string $role): string
    {
        $now = time();
        $payload = [
            'iss' => config('app.url'),
            'sub' => $userID,
            'role' => $role,
            'iat' => $now,
            'exp' => $now + 60 * (int) config('aesss.session_minutes', 60),
        ];

        return JWT::encode($payload, (string) config('aesss.jwt_secret'), 'HS256');
    }

    public static function makeTokenCookie(User $user): Cookie
    {
        return cookie(
            self::TOKEN_COOKIE,
            self::generateJWT((int) $user->userID, $user->role),
            (int) config('aesss.session_minutes', 60),
            null,
            null,
            (bool) config('aesss.secure_cookie', false),
            true,          // HttpOnly: JavaScript cannot read the token
            false,
            'lax'
        );
    }

    /** RBAC redirect: Parent → Parent Portal, NGO Staff → NGO Admin Portal. */
    private function redirectToDashboard(User $user): RedirectResponse
    {
        $route = $user->hasRole(User::ROLE_NGO_STAFF) ? 'ngo.dashboard' : 'parent.dashboard';

        return redirect()->route($route)->withCookie(self::makeTokenCookie($user));
    }
}
