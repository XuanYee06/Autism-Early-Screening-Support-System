<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for P001 User Management (UC01, UC02).
 * Run with: php artisan test --filter=UserManagementTest
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = User::ROLE_PARENT, string $email = 'aisha@example.com'): User
    {
        static $staffSerial = 0;
        $isParent = $role === User::ROLE_PARENT;

        $user = new User([
            'PFName' => $isParent ? 'Aisha' : null,
            'PLName' => $isParent ? 'binti Rahman' : null,
            'SFName' => $isParent ? null : 'NGO',
            'SLName' => $isParent ? null : 'Staff',
            'staffNo' => $isParent ? null : 'S001',
            'email' => $email,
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

    private function asUser(User $user)
    {
        return $this->withCookie(AuthController::TOKEN_COOKIE, AuthController::generateJWT($user->userID, $user->role));
    }

    private function childData(array $override = []): array
    {
        return array_merge([
            'CFName' => 'Adam Haikal',
            'CLName' => 'bin Faiz',
            'childIC' => '250411-01-1235',
            'DOB' => '2025-04-11',
            'gender' => 'Male',
            'relationship' => 'Mother',
        ] + $this->bppokuFields(), $override);
    }

    // ------------------------------------------------------------ UC01

    public function test_parent_can_register_and_password_is_hashed(): void
    {
        $this->post('/register', [
            'PFName' => 'Aisha', 'PLName' => 'binti Rahman',
            'email' => 'Aisha@Example.com',
            'phoneNo' => '012-3456789',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'aisha@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_PARENT, $user->role);
        $this->assertNotSame('Secret123', $user->password);
        $this->assertTrue($user->authenticate('Secret123'));
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->from('/register')->post('/register', [
            'PFName' => 'Aisha', 'PLName' => 'Rahman', 'email' => 'a@example.com', 'phoneNo' => '0123456789',
            'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrors(['password' => AuthController::PASSWORD_MESSAGE]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->makeUser();

        $this->from('/register')->post('/register', [
            'PFName' => 'Other', 'PLName' => 'Person', 'email' => 'aisha@example.com', 'phoneNo' => '0123456789',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors(['email' => 'An account with this email address already exists']);
    }

    public function test_login_shows_invalid_email_and_invalid_password(): void
    {
        $this->makeUser();

        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'Secret123'])
            ->assertSessionHasErrors(['email' => 'Invalid email']);

        $this->from('/login')->post('/login', ['email' => 'aisha@example.com', 'password' => 'Wrong1234'])
            ->assertSessionHasErrors(['password' => 'Invalid password']);
    }

    public function test_parent_login_goes_to_parent_portal_with_token_cookie(): void
    {
        $this->makeUser();

        $this->post('/login', ['email' => 'aisha@example.com', 'password' => 'Secret123'])
            ->assertRedirect(route('parent.dashboard'))
            ->assertCookie(AuthController::TOKEN_COOKIE);
    }

    public function test_ngo_staff_login_goes_to_ngo_portal(): void
    {
        $this->makeUser(User::ROLE_NGO_STAFF, 'staff@example.com');

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'Secret123'])
            ->assertRedirect(route('ngo.dashboard'));
    }

    /** Regression: the form sends NGO_STAFF, the database stores NGO_Staff. */
    public function test_ngo_staff_can_log_in_with_the_ngo_staff_option_and_open_the_portal(): void
    {
        $this->makeUser(User::ROLE_NGO_STAFF, 'staff@example.com');

        $response = $this->post('/login', ['email' => 'staff@example.com', 'password' => 'Secret123', 'role' => 'NGO_STAFF'])
            ->assertRedirect(route('ngo.dashboard'))
            ->assertSessionHasNoErrors();

        $token = $response->getCookie(AuthController::TOKEN_COOKIE)->getValue();
        $this->withCookie(AuthController::TOKEN_COOKIE, $token)->get('/ngo/dashboard')
            ->assertOk()->assertSee('NGO Admin Portal')->assertSee('Manage questions');
    }

    /** Regression: migrate:fresh --seed stopped at the address migration, so no NGO account existed. */
    public function test_seeder_creates_the_ngo_account_and_the_default_cards(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->post('/login', ['email' => 'ngo.staff@aesss.test', 'password' => 'ChangeMe123', 'role' => 'NGO_STAFF'])
            ->assertRedirect(route('ngo.dashboard'));
        $this->assertSame(count(config('aac_cards')), \App\Models\PictureCard::where('isCustom', false)->count());
    }

    public function test_protected_page_needs_a_token(): void
    {
        $this->get('/children')->assertRedirect(route('login'));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->makeUser();
        config(['aesss.session_minutes' => -1]);           // token is already expired
        $token = AuthController::generateJWT($user->userID, $user->role);
        config(['aesss.session_minutes' => 60]);

        $this->withCookie(AuthController::TOKEN_COOKIE, $token)->get('/children')
            ->assertRedirect(route('login'));
    }

    public function test_parent_cannot_open_ngo_portal(): void
    {
        $this->asUser($this->makeUser())->get('/ngo/dashboard')->assertForbidden();
    }

    // ------------------------------------------------------------ UC02

    public function test_parent_can_add_child_profile(): void
    {
        $parent = $this->makeUser();

        $this->asUser($parent)->post('/children', $this->childData(['childIC' => '250411011235']))
            ->assertRedirect(route('children.index'));

        $child = Child::first();
        $this->assertSame($parent->userID, $child->parentID);
        $this->assertSame('250411-01-1235', $child->childIC);   // stored in one format
    }

    public function test_ic_must_match_date_of_birth(): void
    {
        $this->asUser($this->makeUser())->from('/children/create')
            ->post('/children', $this->childData(['DOB' => '2025-04-12']))
            ->assertSessionHasErrors('childIC');

        $this->assertDatabaseCount('children', 0);
    }

    public function test_badly_formatted_ic_is_rejected(): void
    {
        $this->asUser($this->makeUser())->from('/children/create')
            ->post('/children', $this->childData(['childIC' => '2504-1101-12']))
            ->assertSessionHasErrors('childIC');
    }

    public function test_duplicate_ic_is_rejected(): void
    {
        $parent = $this->makeUser();
        $this->asUser($parent)->post('/children', $this->childData());

        $this->asUser($parent)->from('/children/create')->post('/children', $this->childData())
            ->assertSessionHasErrors(['childIC' => 'A child profile with this IC number already exists']);

        $this->assertDatabaseCount('children', 1);
    }

    public function test_parent_can_edit_own_child_but_not_the_ic(): void
    {
        $parent = $this->makeUser();
        $this->asUser($parent)->post('/children', $this->childData());
        $child = Child::first();

        $this->asUser($parent)->put("/children/{$child->childID}", [
            'CFName' => 'Adam', 'CLName' => 'Haikal', 'relationship' => 'Guardian', 'childIC' => '990101-01-1111'  // ignored: IC is locked
        ] + $this->bppokuFields())->assertRedirect(route('children.index'));

        $child->refresh();
        $this->assertSame('Adam Haikal', $child->Cname);
        $this->assertSame('250411-01-1235', $child->childIC);
    }

    public function test_parent_cannot_see_or_edit_another_parents_child(): void
    {
        $owner = $this->makeUser();
        $this->asUser($owner)->post('/children', $this->childData());
        $child = Child::first();

        $other = $this->makeUser(User::ROLE_PARENT, 'other@example.com');
        $this->asUser($other)->get("/children/{$child->childID}")->assertNotFound();
        $this->asUser($other)->put("/children/{$child->childID}", [
            'CFName' => 'Hacked', 'CLName' => 'X', 'relationship' => 'Guardian'
        ])->assertNotFound();

        $this->assertSame('Adam Haikal bin Faiz', $child->fresh()->Cname);
    }

    // ------------------------------------------------- SDD v4 additions

    public function test_wrong_role_selection_is_rejected(): void
    {
        $this->makeUser();   // a Parent account

        $this->from('/login')->post('/login', ['email' => 'aisha@example.com', 'password' => 'Secret123', 'role' => 'NGO_STAFF'])
            ->assertSessionHasErrors('role');

        $this->post('/login', ['email' => 'aisha@example.com', 'password' => 'Secret123', 'role' => 'PARENT'])
            ->assertRedirect(route('parent.dashboard'));
    }

    public function test_google_account_without_password_cannot_log_in_with_the_form(): void
    {
        $user = new User(['PFName' => 'G', 'PLName' => 'User', 'email' => 'g@example.com', 'role' => User::ROLE_PARENT, 'accRegistrationDetails' => now()]);
        $user->save();

        $this->from('/login')->post('/login', ['email' => 'g@example.com', 'password' => 'anything1'])
            ->assertSessionHasErrors(['password' => 'Invalid password']);
    }

    public function test_children_are_listed_oldest_first(): void
    {
        $parent = $this->makeUser();
        $this->asUser($parent)->post('/children', $this->childData());   // 2025-04-11
        $this->asUser($parent)->post('/children', $this->childData([
            'CFName' => 'Aina', 'CLName' => 'Test', 'childIC' => '241105-10-5678', 'DOB' => '2024-11-05',
        ]));

        $names = (new \App\DataAccess\ChildDA())->findByParent($parent->userID)->pluck('Cname')->all();
        $this->assertSame(['Aina Test', 'Adam Haikal bin Faiz'], $names);
    }

    public function test_parent_can_delete_own_child_without_records(): void
    {
        $parent = $this->makeUser();
        $this->asUser($parent)->post('/children', $this->childData());
        $child = Child::first();

        $this->asUser($parent)->delete("/children/{$child->childID}")
            ->assertRedirect(route('children.index'))
            ->assertSessionHas('success', 'Child profile deleted.');

        $this->assertDatabaseCount('children', 0);
    }

    public function test_child_with_screening_records_cannot_be_deleted(): void
    {
        $parent = $this->makeUser();
        $child = $this->createChildAged($parent, 20);

        // A completed M-CHAT-R test now belongs to this child (P002).
        $this->asUser($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(1)]);
        $this->assertDatabaseCount('screening_tests', 1);

        $this->asUser($parent)->delete("/children/{$child->childID}")
            ->assertSessionHasErrors(['child' => \App\Http\Controllers\ChildProfileController::HAS_RECORDS_MESSAGE]);

        $this->assertDatabaseCount('children', 1);
    }

    public function test_parent_cannot_delete_another_parents_child(): void
    {
        $owner = $this->makeUser();
        $this->asUser($owner)->post('/children', $this->childData());
        $child = Child::first();

        $other = $this->makeUser(User::ROLE_PARENT, 'other@example.com');
        $this->asUser($other)->delete("/children/{$child->childID}")->assertNotFound();

        $this->assertDatabaseCount('children', 1);
    }
}
