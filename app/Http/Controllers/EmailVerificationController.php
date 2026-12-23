<?php

namespace App\Http\Controllers;

use App\DataAccess\UserDA;
use App\Models\User;
use App\Support\EmailVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Email verification after registration. The link in the email is signed and
 * works without logging in. A verified parent also gets notifications by email.
 */
class EmailVerificationController extends Controller
{
    public function __construct(private UserDA $userDA, private EmailVerifier $verifier)
    {
    }

    /** GET /email/verify/{id}/{hash} (signed). */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = $this->userDA->findById($id);
        if ($user === null || ! $this->verifier->hashMatches($user, $hash)) {
            return redirect()->route('login')->withErrors(['email' => __('This verification link is not valid.')]);
        }

        if (! $user->isEmailVerified()) {
            $user->markEmailAsVerified();
            $user->save();
        }

        $loggedIn = $request->cookie(AuthController::TOKEN_COOKIE) !== null;

        return redirect()->route($loggedIn ? 'parent.dashboard' : 'login')
            ->with('success', __('Thank you, your email address is verified. You will now also get notifications by email.'));
    }

    /** POST /email/verification-notification (logged-in parent): send a new link. */
    public function resend(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');
        if ($user->isEmailVerified()) {
            return back()->with('success', __('Your email address is already verified.'));
        }

        return $this->sendAndRespond($user, back());
    }

    /** Sends the link and adds the right message to $response. Used after registration too. */
    public function sendAndRespond(User $user, RedirectResponse $response, string $prefix = ''): RedirectResponse
    {
        $status = $this->verifier->send($user);

        return match ($status) {
            'sent' => $response->with('success', trim($prefix . ' ' . __('We sent a verification link to :email. Please check your inbox (and spam folder).', ['email' => $user->email]))),
            'local' => $response->with('success', trim($prefix . ' ' . __('Local testing mode: email is not set up, so no email was sent. Use the link below to verify the email address.')))
                ->with('verify_link', $this->verifier->link($user)),
            default => $response->with('success', trim($prefix . ' ' . __('The verification email could not be sent right now. You can send it again from your dashboard.'))),
        };
    }
}
