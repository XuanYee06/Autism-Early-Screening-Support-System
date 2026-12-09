<?php

namespace App\Http\Middleware;

use App\DataAccess\NotificationDA;
use App\DataAccess\UserDA;
use App\Http\Controllers\AuthController;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Domain Layer – <<middleware>> AuthenticateJWT (P001, used by every subsystem)
 *
 * Usage in routes: ->middleware('jwt:PARENT') or ->middleware('jwt:NGO_STAFF')
 *  1. Reads the JWT from the HttpOnly cookie and checks the signature and expiry.
 *  2. Checks the user still exists and has the required role (RBAC).
 *  3. Re-issues the token on every request, so the session only ends after
 *     60 minutes of inactivity (Section 2.5 Security).
 */
class AuthenticateJWT
{
    public function __construct(private UserDA $userDA)
    {
    }

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $token = $request->cookie(AuthController::TOKEN_COOKIE);
        if (! $token && $request->expectsJson()) {
            // AJAX calls (e.g. the AAC board's tap logging) get a status code, not a redirect.
            return response()->json(['message' => 'Please log in to continue.'], 401);
        }
        if (! $token) {
            return redirect()->route('login')->withErrors(['email' => 'Please log in to continue.']);
        }

        $claims = $this->decodeToken($token);
        if ($claims === null) {
            return redirect()->route('login')
                ->withoutCookie(AuthController::TOKEN_COOKIE)
                ->withErrors(['email' => 'Your session has expired. Please log in again.']);
        }

        $user = $this->userDA->findById((int) $claims->sub);
        if ($user === null) {
            return redirect()->route('login')->withoutCookie(AuthController::TOKEN_COOKIE);
        }

        if (! $user->hasRole($role)) {
            abort(403, 'You do not have access to this page.');
        }

        $request->attributes->set('authUser', $user);
        View::share('authUser', $user);
        if ($user->hasRole('PARENT')) {
            // Badge in the Parent Portal menu (P004 notification banner).
            View::share('unreadCount', app(NotificationDA::class)->countUnread((int) $user->userID));
        }

        $response = $next($request);

        // Sliding 60-minute inactivity window.
        $response->headers->setCookie(AuthController::makeTokenCookie($user));

        return $response;
    }

    /** Returns the token claims, or null if the token is invalid or expired. */
    private function decodeToken(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key((string) config('aesss.jwt_secret'), 'HS256'));
        } catch (\Throwable $e) {
            return null;
        }
    }
}
