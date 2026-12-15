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
        static $staffSerial = 0;
        $isParent = $role === User::ROLE_PARENT;

        $user = new User([
            'PFName' => $isParent ? 'Aisha' : null,
            'PLName' => $isParent ? 'binti Rahman' : null,
            'SFName' => $isParent ? null : 'NGO',
            'SLName' => $isParent ? null : 'Staff',
            'staffNo' => $isParent ? null : 'S' . str_pad((string) ++$staffSerial, 3, '0', STR_PAD_LEFT),
            'email' => $email ?? uniqid('user') . '@example.com',
            'phoneNo' => '012-3456789',
            'street' => $isParent ? 'No. 12, Jalan Melati 3' : null,
            'city' => $isParent ? 'Skudai' : null,
            'postcode' => $isParent ? '81300' : null,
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
            'CFName' => $name,
            'CLName' => 'Test',
            'childIC' => $dob->format('ymd') . '-14-' . $serial,
            'DOB' => $dob->toDateString(),
            'gender' => 'Male',
            'address' => 'No. 12, Jalan Meranti 3, 81300 Skudai',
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

    /** The BPPOKU Bahagian A part of a valid child form post (a toddler, mother as next of kin). */
    protected function bppokuFields(array $override = [], array $nextOfKin = []): array
    {
        return array_replace_recursive([
            'militaryIcNo' => '',
            'maritalStatus' => 'Not married',
            'numberOfChildren' => 0,
            'homePhone' => '07-5531234',
            'officePhone' => '',
            'mobilePhone' => '',
            'email' => '',
            'state' => 'Johor',
            'educationLevel' => 'No schooling',
            'educationLevelOther' => '',
            'fieldOfStudy' => '',
            'institutionName' => '',
            'employmentSector' => 'Not applicable',
            'employmentStatus' => 'Not working',
            'otherIncomeSource' => '',
            'seekingEmployment' => '0',
            'nextOfKin' => array_merge([
                'icNo' => '900215-01-5678',
                'passportNo' => '',
                'fullName' => 'Aisha binti Rahman',
                'nationality' => 'Malaysia',
                'relationship' => 'Mother',
                'occupation' => 'Teacher',
                'monthlyIncome' => 'RM3000-RM3999',
                'permanentAddress' => 'No. 12, Jalan Melati 3',
                'permanentPostcode' => '81300',
                'permanentCity' => 'Skudai',
                'permanentState' => 'Johor',
                'homePhone' => '',
                'officePhone' => '',
                'mobilePhone' => '012-3456789',
                'email' => 'aisha@example.com',
                'mailingSameAsPermanent' => '1',
            ], $nextOfKin),
        ], $override);
    }
}
