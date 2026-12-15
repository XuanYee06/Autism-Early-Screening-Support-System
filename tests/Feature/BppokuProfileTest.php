<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildNextOfKin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P001 Profile Management – JKM BPPOKU (Pindaan 2019) Bahagian A.
 * Run with: vendor/bin/phpunit --filter=BppokuProfileTest
 */
class BppokuProfileTest extends TestCase
{
    use RefreshDatabase;

    /** A complete child form post: the basic profile plus BPPOKU Bahagian A. */
    private function formData(array $override = [], array $nextOfKin = []): array
    {
        return array_replace_recursive([
            'CFName' => 'Adam Haikal',
            'CLName' => 'bin Faiz',
            'childIC' => '250411-01-1235',
            'DOB' => '2025-04-11',
            'gender' => 'Male',
            'relationship' => 'Mother',
        ], $this->bppokuFields($override, $nextOfKin));
    }

    public function test_add_form_shows_all_four_bahagian_a_sections_and_prefills_next_of_kin(): void
    {
        $parent = $this->createAccount();

        $this->actingAsAccount($parent)->get('/children/create')
            ->assertOk()
            ->assertSeeInOrder(['Maklumat Peribadi', 'Maklumat Pendidikan', 'Maklumat Pekerjaan', 'Maklumat Waris Terdekat'])
            ->assertSee('No. KP Tentera')
            ->assertSee('Bilangan Anak')
            ->assertSee('Alamat Tetap')
            ->assertSee('value="' . $parent->Pname . '"', false)
            ->assertSee('value="' . $parent->email . '"', false)
            ->assertSee('No. 12, Jalan Melati 3');          // parent's street → permanent address
    }

    public function test_full_profile_and_next_of_kin_are_saved(): void
    {
        $parent = $this->createAccount();

        $this->actingAsAccount($parent)->post('/children', $this->formData([
            'institutionName' => 'Tadika Sri Melati',
            'educationLevel' => 'Pre-school',
        ]))->assertRedirect(route('children.index'))->assertSessionHas('success', 'Child profile saved.');

        $child = Child::first();
        $this->assertSame('Adam Haikal bin Faiz', $child->Cname);       // existing fields unchanged
        $this->assertSame('No. 12, Jalan Melati 3, 81300 Skudai', $child->address);
        $this->assertSame('Johor', $child->state);
        $this->assertSame('Pre-school', $child->educationLevel);
        $this->assertSame('Not applicable', $child->employmentSector);
        $this->assertFalse($child->seekingEmployment);

        $nok = $child->nextOfKin;
        $this->assertSame('Aisha binti Rahman', $nok->fullName);
        $this->assertSame('900215-01-5678', $nok->icNo);
        $this->assertSame('Mother', $nok->relationship);
        // "Same as permanent address" copies the permanent address.
        $this->assertSame($nok->permanentAddress, $nok->mailingAddress);
        $this->assertSame('81300', $nok->mailingPostcode);

        $this->actingAsAccount($parent)->get("/children/{$child->childID}")
            ->assertOk()
            ->assertSee('Tadika Sri Melati')
            ->assertSee('Not applicable (Tidak Berkenaan)')
            ->assertSee('Maklumat Waris Terdekat');
    }

    public function test_required_bahagian_a_fields_and_formats(): void
    {
        $this->actingAsAccount($this->createAccount())->from('/children/create')
            ->post('/children', $this->formData(
                ['state' => 'Atlantis', 'homePhone' => '12345', 'educationLevel' => 'Other'],
                ['fullName' => '', 'mobilePhone' => '', 'relationship' => 'Other', 'icNo' => '900215-00-5678', 'permanentPostcode' => '813']
            ))
            ->assertSessionHasErrors([
                'state', 'homePhone',
                'educationLevelOther',                  // "Other" needs the text
                'nextOfKin.fullName', 'nextOfKin.mobilePhone',
                'nextOfKin.relationshipOther',
                'nextOfKin.icNo',                       // place-of-birth code 00
                'nextOfKin.permanentPostcode',
            ]);

        $this->assertDatabaseCount('children', 0);
    }

    public function test_basic_and_bppoku_errors_are_shown_together(): void
    {
        $this->actingAsAccount($this->createAccount())->from('/children/create')
            ->post('/children', $this->formData(['CFName' => '', 'state' => '']))
            ->assertSessionHasErrors(['CFName', 'state']);
    }

    public function test_next_of_kin_needs_mykad_or_passport(): void
    {
        $parent = $this->createAccount();
        $this->actingAsAccount($parent)->from('/children/create')
            ->post('/children', $this->formData([], ['icNo' => '', 'passportNo' => '']))
            ->assertSessionHasErrors(['nextOfKin.icNo' => 'Enter a MyKad number or a passport number']);

        $this->actingAsAccount($parent)->post('/children', $this->formData([], [
            'icNo' => '', 'passportNo' => 'A12345678', 'nationality' => 'Other', 'nationalityOther' => 'Indonesia',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Indonesia', ChildNextOfKin::first()->nationalityText());
    }

    public function test_employer_fields_are_required_only_when_working_and_cleared_otherwise(): void
    {
        $parent = $this->createAccount();

        $this->actingAsAccount($parent)->from('/children/create')
            ->post('/children', $this->formData(['employmentSector' => 'Private', 'occupation' => '']))
            ->assertSessionHasErrors('occupation');

        // Sector "Not applicable": anything typed in the employer fields is not kept.
        $this->actingAsAccount($parent)->post('/children', $this->formData([
            'employerName' => 'Should not be saved', 'incomeRange' => 'Below RM500',
        ]))->assertSessionHasNoErrors();

        $child = Child::first();
        $this->assertNull($child->employerName);
        $this->assertNull($child->incomeRange);
    }

    public function test_separate_mailing_address_is_required_when_not_the_same(): void
    {
        $parent = $this->createAccount();
        $this->actingAsAccount($parent)->from('/children/create')
            ->post('/children', $this->formData([], ['mailingSameAsPermanent' => '']))
            ->assertSessionHasErrors(['nextOfKin.mailingAddress', 'nextOfKin.mailingPostcode']);

        $this->actingAsAccount($parent)->post('/children', $this->formData([], [
            'mailingSameAsPermanent' => '',
            'mailingAddress' => 'PO Box 88', 'mailingPostcode' => '80990', 'mailingCity' => 'Johor Bahru', 'mailingState' => 'Johor',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('PO Box 88', ChildNextOfKin::first()->mailingAddress);
    }

    public function test_edit_updates_bppoku_and_next_of_kin_but_keeps_ic_dob_and_gender(): void
    {
        $parent = $this->createAccount();
        $this->actingAsAccount($parent)->post('/children', $this->formData());
        $child = Child::first();

        $this->actingAsAccount($parent)->get("/children/{$child->childID}/edit")
            ->assertOk()->assertSee('IC number cannot be changed.')->assertSee('900215-01-5678');

        $this->actingAsAccount($parent)->put("/children/{$child->childID}", $this->formData(
            ['institutionName' => 'Taska Permata', 'childIC' => '990101-01-1111', 'DOB' => '1999-01-01', 'gender' => 'Female'],
            ['relationship' => 'Other', 'relationshipOther' => 'Grandmother', 'fullName' => 'Fatimah binti Ali']
        ))->assertRedirect(route('children.index'));

        $child->refresh();
        $this->assertSame('Taska Permata', $child->institutionName);
        $this->assertSame('Grandmother', $child->nextOfKin->relationshipText());
        $this->assertSame('Fatimah binti Ali', $child->nextOfKin->fullName);
        $this->assertSame(1, ChildNextOfKin::count());
        $this->assertSame('250411-01-1235', $child->childIC);
        $this->assertSame('2025-04-11', $child->DOB->toDateString());
        $this->assertSame('Male', $child->gender);
    }
}
