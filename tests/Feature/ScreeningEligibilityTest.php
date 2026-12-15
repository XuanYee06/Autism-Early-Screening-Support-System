<?php

namespace Tests\Feature;

use App\Models\Child;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Register children who are eligible / not eligible for the M-CHAT-R screening
 * (eligible only from 18 to 24 months). Run: vendor/bin/phpunit --filter=ScreeningEligibilityTest
 */
class ScreeningEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private function register($parent, int $months, string $name = 'Adam')
    {
        $dob = now()->subMonths($months)->subDays(3);

        return $this->actingAsAccount($parent)->post('/children', [
            'CFName' => $name,
            'CLName' => 'bin Faiz',
            'childIC' => $dob->format('ymd') . '-01-1235',
            'DOB' => $dob->toDateString(),
            'gender' => 'Male',
            'relationship' => 'Mother',
        ] + $this->bppokuFields());
    }

    public function test_registering_a_20_month_old_says_eligible(): void
    {
        $this->register($this->createAccount(), 20)
            ->assertSessionHas('success', 'Child profile saved.')
            ->assertSessionHas('eligibility.eligible', true);

        $this->assertStringContainsString('20 months old. Eligible for screening', session('eligibility.text'));
    }

    public function test_registering_a_12_month_old_says_not_eligible_yet_with_the_start_date(): void
    {
        $this->register($this->createAccount(), 12)->assertSessionHas('eligibility.eligible', false);

        $start = Child::first()->screeningStartDate()->format('d M Y');
        $this->assertStringContainsString("Not eligible yet – can be screened from {$start}", session('eligibility.text'));
    }

    public function test_registering_a_26_month_old_says_not_eligible(): void
    {
        $this->register($this->createAccount(), 26)->assertSessionHas('eligibility.eligible', false);

        $this->assertStringContainsString('only for children aged 18 to 24 months', session('eligibility.text'));
    }

    public function test_boundaries_17_18_24_25_months(): void
    {
        $parent = $this->createAccount();
        $expected = [17 => false, 18 => true, 24 => true, 25 => false];

        foreach ($expected as $months => $eligible) {
            $child = $this->createChildAged($parent, $months, "Child{$months}");
            $this->assertSame($eligible, $child->isEligibleForScreening(), "{$months} months");

            $response = $this->actingAsAccount($parent)->get("/screening/{$child->childID}");
            $eligible
                ? $response->assertOk()->assertSee('If you point at something far away')
                : $response->assertRedirect(route('screening.index'))->assertSessionHasErrors('child');
        }
    }

    public function test_screening_list_only_offers_start_test_to_eligible_children(): void
    {
        $parent = $this->createAccount();
        $ok = $this->createChildAged($parent, 20, 'Aina');
        $young = $this->createChildAged($parent, 10, 'Ilham');

        $this->actingAsAccount($parent)->get('/screening')
            ->assertOk()
            ->assertSee(route('screening.start', $ok->childID), false)
            ->assertDontSee(route('screening.start', $young->childID), false)
            ->assertSee('Not eligible');
    }

    public function test_child_list_and_profile_show_the_eligibility(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 30, 'Sofia');

        $this->actingAsAccount($parent)->get('/children')->assertOk()->assertSee('Not eligible');
        $this->actingAsAccount($parent)->get("/children/{$child->childID}")->assertOk()->assertSee('M-CHAT-R screening')->assertSee('Not eligible');
    }

    public function test_an_ineligible_child_cannot_submit_answers_directly(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 26);

        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(1)])
            ->assertRedirect(route('screening.index'))->assertSessionHasErrors('child');

        $this->assertDatabaseCount('screening_tests', 0);
    }
}
