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
        $details = $request->only(['fullName', 'email', 'password', 'password_confirmation', 'phoneNo']);

        $errors = $this->validateDetails($details);
        if ($errors->isNotEmpty()) {
            return back()->withErrors($errors)->withInput($request->except('password', 'password_confirmation'));
        }

        if ($this->checkDuplicateEmail($details['email'])) {
            // US001 E1
            return back()
                ->withErrors(['email' => 'An account with this email address already exists'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user = new User([
            'fullName' => trim($details['fullName']),
            'email' => strtolower(trim($details['email'])),
            'phoneNo' => trim($details['phoneNo']),
            'role' => User::ROLE_PARENT,
            'accRegistrationDetails' => now(),
        ]);
        $user->setPassword($details['password']);
        $this->userDA->insertUser($user);

        return redirect()->route('login')->with('success', 'Account created. Please log in.');
    }

    /** Returns the validation errors; an empty bag means the details are valid. */
    private function validateDetails(array $details): MessageBag
    {
        $validator = Validator::make($details, [
            'fullName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
            'phoneNo' => ['required', 'regex:/^(\+?6?01)[0-9]-?[0-9]{7,8}$/'],
        ], [
            'required' => 'This field is required',
            'email.email' => 'Please enter a valid email address',
            'password.min' => self::PASSWORD_MESSAGE,          // US001 E2
            'password.regex' => self::PASSWORD_MESSAGE,
            'password.confirmed' => 'The two passwords do not match',
            'phoneNo.regex' => 'Please enter a valid Malaysian mobile number, e.g. 012-3456789',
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
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'role' => ['nullable', 'in:' . User::ROLE_PARENT . ',' . User::ROLE_NGO_STAFF],
        ], ['required' => 'This field is required']);

        $user = $this->userDA->findByEmail($request->input('email'));
        if ($user === null) {
            return back()->withErrors(['email' => 'Invalid email'])->onlyInput('email');
        }

        if (! $user->authenticate($request->input('password'))) {
            return back()->withErrors(['password' => 'Invalid password'])->onlyInput('email');
        }

        // "I am a" selector on the Login page (Figure 6.2.1.2). The portal is still
        // decided by the stored role; the selector only catches a wrong choice.
        $selected = $request->input('role');
        if ($selected !== null && ! $user->hasRole($selected)) {
            $label = $user->hasRole(User::ROLE_NGO_STAFF) ? 'NGO Staff' : 'Parent';

            return back()->withErrors(['role' => "This account is registered as {$label}. Please select {$label} and log in again."])
                ->withInput($request->only('email', 'role'));
        }

        return $this->redirectToDashboard($user);
    }

    /** US001 A1: send the user to Google's consent screen (OAuth 2.0). */
    public function loginWithGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /** US001 A1: Google returns here. New users are registered as Parents. */
    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed. Please try again.']);
        }

        $user = $this->userDA->findByEmail($googleUser->getEmail());
        if ($user === null) {
            $user = new User([
                'fullName' => $googleUser->getName() ?: $googleUser->getEmail(),
                'email' => strtolower($googleUser->getEmail()),
                'role' => User::ROLE_PARENT,
                'accRegistrationDetails' => now(),
            ]);
            $this->userDA->insertUser($user);   // no local password
        }

        return $this->redirectToDashboard($user);
    }

    // ----------------------------------------------------- password reset

    /** US001 A2. The same message is shown whether or not the email exists. */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], ['required' => 'This field is required']);

        Password::sendResetLink(['email' => strtolower($request->input('email'))]);

        return back()->with('success', 'If this email is registered, a reset link has been sent.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
        ], [
            'required' => 'This field is required',
            'password.min' => self::PASSWORD_MESSAGE,
            'password.regex' => self::PASSWORD_MESSAGE,
            'password.confirmed' => 'The two passwords do not match',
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
            return redirect()->route('login')->with('success', 'Password updated. Please log in.');
        }

        return back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }

    // ------------------------------------------------------------- logout

    public function logout(): RedirectResponse
    {
        return redirect()->route('login')
            ->withoutCookie(self::TOKEN_COOKIE)
            ->with('success', 'You have been logged out.');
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
