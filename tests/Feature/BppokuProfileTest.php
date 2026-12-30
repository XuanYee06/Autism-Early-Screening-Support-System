<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BppokuProfileTest extends TestCase
{
    use RefreshDatabase;

    private function childForm(array $override = []): array
    {
        return $override + [
            'CFName' => 'Adam', 'CLName' => 'Hakim', 'childIC' => '250411-01-1235',
            'DOB' => '2025-04-11', 'gender' => 'Male', 'relationship' => 'Mother',
        ] + $this->bppokuFields();
    }

    private function parentUser(): User
    {
        $user = User::create(['PFName' => 'Aisha', 'PLName' => 'Rahman', 'email' => 'aisha@example.com',
            'password' => 'Secret123', 'role' => 'PARENT', 'street' => 'Parent Street', 'city' => 'Muar', 'postcode' => '84000']);
        $user->markEmailAsVerified();

        return $user;
    }

    public function test_form_has_only_personal_details_and_address(): void
    {
        $this->actingAsAccount($this->parentUser())->get('/children/create')
            ->assertOk()->assertSee('name="street"', false)->assertSee('name="state"', false)
            ->assertDontSee('name="educationLevel"', false)->assertDontSee('name="employmentSector"', false)
            ->assertDontSee('nextOfKin', false)
            ->assertDontSee('name="militaryIcNo"', false)->assertDontSee('name="maritalStatus"', false)
            ->assertDontSee('name="numberOfChildren"', false)->assertDontSee('name="homePhone"', false)
            ->assertDontSee('name="officePhone"', false)->assertSee('name="mobilePhone"', false)->assertDontSee('Parent Street');
    }

    public function test_child_address_is_stored_separately_from_parent(): void
    {
        $this->actingAsAccount($this->parentUser())->post('/children', $this->childForm())->assertSessionHasNoErrors();

        $child = Child::firstOrFail();
        $this->assertSame('No. 5, Jalan Kenanga 1', $child->street);
        $this->assertSame('No. 5, Jalan Kenanga 1, 81300 Skudai, Johor', $child->address);
    }

    public function test_child_address_parts_are_required(): void
    {
        $this->actingAsAccount($this->parentUser())
            ->post('/children', $this->childForm(['street' => '', 'city' => '', 'postcode' => '', 'state' => '']))
            ->assertSessionHasErrors(['street', 'city', 'postcode', 'state']);
    }

    public function test_parent_cannot_change_email(): void
    {
        $parent = $this->parentUser();
        $this->actingAsAccount($parent)->put('/profile', [
            'PFName' => 'Aisha', 'PLName' => 'Rahman', 'email' => 'other@example.com', 'phoneNo' => '012-3456789',
            'street' => 'Parent Street', 'city' => 'Muar', 'postcode' => '84000', 'state' => 'Johor',
        ])->assertSessionHasNoErrors();

        $this->assertSame('aisha@example.com', $parent->fresh()->email);
        $this->assertSame('Johor', $parent->fresh()->state);
    }

    public function test_pages_translate(): void
    {
        $parent = $this->parentUser();
        foreach (['ms' => 'Butiran peribadi', 'zh' => '个人资料'] as $locale => $text) {
            $this->withSession(['locale' => $locale])->actingAsAccount($parent)->get('/children/create')->assertSee($text);
        }
    }
}
