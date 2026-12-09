<?php

namespace Tests;

use App\Http\Controllers\AuthController;
use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['aesss.jwt_secret' => 'test-secret-that-is-long-enough-for-hs256-signing']);
    }

    protected function createAccount(string $role = User::ROLE_PARENT, ?string $email = null): User
    {
        $user = new User([
            'fullName' => $role === User::ROLE_PARENT ? 'Aisha binti Rahman' : 'NGO Staff',
            'email' => $email ?? uniqid('user') . '@example.com',
            'phoneNo' => '012-3456789',
            'role' => $role,
            'accRegistrationDetails' => now(),
        ]);
        $user->setPassword('Secret123');
        $user->save();

        return $user;
    }

    /** Sends the request with a valid JWT cookie for this user. */
    protected function actingAsAccount(User $user): static
    {
        return $this->withCredentials()->withCookie(AuthController::TOKEN_COOKIE, AuthController::generateJWT($user->userID, $user->role));
    }

    /** A child aged $months months today, owned by $parent. */
    protected function createChildAged(User $parent, int $months, string $name = 'Ilham'): Child
    {
        $dob = now()->subMonths($months)->subDays(3);
        static $serial = 1000;
        $serial++;

        $child = new Child([
            'parentID' => $parent->userID,
            'childName' => $name,
            'ic' => $dob->format('ymd') . '-14-' . $serial,
            'dateOfBirth' => $dob->toDateString(),
            'gender' => 'Male',
            'address' => 'No. 12, Jalan Melati 3, 81300 Skudai, Johor',
            'relationship' => 'Mother',
        ]);
        $child->parentID = $parent->userID;
        $child->save();

        return $child;
    }

    /** 20 answers keyed 1–20 that give exactly $score points. */
    protected function answersWithScore(int $score): array
    {
        $answers = [];
        for ($n = 1; $n <= 20; $n++) {
            // Not-at-risk answer: "No" for 2, 5, 12; "Yes" for the rest.
            $answers[$n] = in_array($n, [2, 5, 12], true) ? 'No' : 'Yes';
        }
        foreach (array_slice(range(1, 20), 0, $score) as $n) {
            $answers[$n] = in_array($n, [2, 5, 12], true) ? 'Yes' : 'No';
        }

        return $answers;
    }
}
