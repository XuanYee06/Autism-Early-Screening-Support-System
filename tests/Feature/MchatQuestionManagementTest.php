<?php

namespace Tests\Feature;

use App\Models\MchatQuestion;
use App\Models\MchatSetting;
use App\Models\ScreeningTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** NGO staff edit the M-CHAT-R questions. Run with: php artisan test --filter=MchatQuestionManagementTest */
class MchatQuestionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_loads_the_20_official_questions_and_cut_offs(): void
    {
        $this->assertSame(20, MchatQuestion::where('isActive', true)->count());
        $this->assertSame(['Yes'], MchatQuestion::whereIn('officialItem', [2, 5, 12])->pluck('atRiskAnswer')->unique()->values()->all());
        $settings = MchatSetting::first();
        $this->assertSame([2, 7], [$settings->lowMax, $settings->mediumMax]);
    }

    public function test_only_ngo_staff_can_open_the_question_page(): void
    {
        $this->actingAsAccount($this->createAccount())->get('/ngo/questions')->assertForbidden();

        $this->actingAsAccount($this->staff())->get('/ngo/questions')
            ->assertOk()->assertSee('official M-CHAT-R', false)->assertSee('If you point at something far away');
    }

    public function test_reworded_question_is_shown_to_parents_and_flagged_as_edited(): void
    {
        $q1 = MchatQuestion::where('officialItem', 1)->first();

        $this->actingAsAccount($this->staff())->put("/ngo/questions/{$q1->questionID}", [
            'questionText' => 'When you point at a toy across the room, does your child look at it?',
            'questionText_ms' => 'Apabila anda menunjuk ke arah mainan, adakah anak anda melihatnya?',
            'atRiskAnswer' => 'No',
        ])->assertRedirect(route('ngo.questions.index'));

        $this->assertTrue($q1->fresh()->isModified());
        $this->actingAsAccount($this->staff())->get('/ngo/questions')->assertSee('Edited')->assertSee('changed from the official');

        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $this->actingAsAccount($parent)->get("/screening/{$child->childID}")
            ->assertSee('When you point at a toy across the room')
            ->assertDontSee('If you point at something far away')
            ->assertSee('Adapted by the NGO from');

        // Parent who chose Bahasa Melayu sees the translation.
        $this->actingAsAccount($parent)->withSession(['locale' => 'ms'])->get("/screening/{$child->childID}")
            ->assertSee('Apabila anda menunjuk ke arah mainan');
    }

    public function test_added_question_is_scored_with_its_at_risk_answer(): void
    {
        $this->actingAsAccount($this->staff())->post('/ngo/questions', [
            'questionText' => 'Does your child line up toys in a row and get upset if they are moved?',
            'atRiskAnswer' => 'Yes',
        ])->assertRedirect(route('ngo.questions.index'));

        $new = MchatQuestion::whereNull('officialItem')->first();
        $this->assertSame(21, $new->sortOrder);

        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $this->actingAsAccount($parent)->get("/screening/{$child->childID}")->assertSee('All 21 questions are required');

        $answers = $this->answersWithScore(2);
        $answers[$new->questionID] = 'Yes';                 // at-risk answer → 3 points → Medium
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $answers]);

        $test = ScreeningTest::first();
        $this->assertSame(3, $test->totalScore);
        $this->assertSame('MEDIUM', $test->riskLevel);
        $this->assertCount(21, $test->questionAnswers);
        $this->assertSame('Does your child line up toys in a row and get upset if they are moved?', $test->questionAnswers[20]['question']);
    }

    public function test_hidden_question_is_not_asked_and_old_tests_keep_their_questions(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(0)]);
        $oldTest = ScreeningTest::first();

        $q13 = MchatQuestion::where('officialItem', 13)->first();
        $this->actingAsAccount($this->staff())->patch("/ngo/questions/{$q13->questionID}/toggle");
        $this->assertFalse($q13->fresh()->isActive);

        $this->actingAsAccount($parent)->get("/screening/{$child->childID}")
            ->assertDontSee('Does your child walk?')->assertSee('All 19 questions are required');

        // The saved test still has all 20 questions as they were.
        $this->assertCount(20, $oldTest->fresh()->questionAnswers);
        $this->assertSame('Does your child walk?', $oldTest->fresh()->questionAnswers[12]['question']);
    }

    public function test_questions_can_be_reordered(): void
    {
        $q2 = MchatQuestion::where('officialItem', 2)->first();
        $this->actingAsAccount($this->staff())->patch("/ngo/questions/{$q2->questionID}/move", ['direction' => 'up']);

        $order = MchatQuestion::orderBy('sortOrder')->pluck('officialItem')->take(3)->all();
        $this->assertSame([2, 1, 3], $order);
    }

    public function test_official_items_cannot_be_deleted_but_ngo_questions_can(): void
    {
        $staff = $this->staff();
        $q1 = MchatQuestion::where('officialItem', 1)->first();
        $this->actingAsAccount($staff)->delete("/ngo/questions/{$q1->questionID}")->assertSessionHasErrors('questions');
        $this->assertNotNull($q1->fresh());

        $this->actingAsAccount($staff)->post('/ngo/questions', ['questionText' => 'Does your child enjoy water play?', 'atRiskAnswer' => 'No']);
        $new = MchatQuestion::whereNull('officialItem')->first();
        $this->actingAsAccount($staff)->delete("/ngo/questions/{$new->questionID}")->assertSessionHas('success');
        $this->assertNull($new->fresh());
    }

    public function test_question_validation(): void
    {
        $this->actingAsAccount($this->staff())->post('/ngo/questions', ['questionText' => 'Short', 'atRiskAnswer' => 'Maybe'])
            ->assertSessionHasErrors(['questionText', 'atRiskAnswer']);
        $this->assertSame(0, MchatQuestion::whereNull('officialItem')->count());
    }

    public function test_cut_offs_can_be_changed_and_are_validated(): void
    {
        $staff = $this->staff();

        $this->actingAsAccount($staff)->put('/ngo/questions/scoring', ['lowMax' => 5, 'mediumMax' => 4])->assertSessionHasErrors('mediumMax');
        $this->actingAsAccount($staff)->put('/ngo/questions/scoring', ['lowMax' => 2, 'mediumMax' => 20])->assertSessionHasErrors('mediumMax');

        $this->actingAsAccount($staff)->put('/ngo/questions/scoring', ['lowMax' => 3, 'mediumMax' => 9])->assertSessionHas('success');

        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(3)]);
        $this->assertSame('LOW', ScreeningTest::first()->riskLevel);   // 3 is Low with the new cut-offs
    }

    public function test_restore_official_undoes_all_changes(): void
    {
        $staff = $this->staff();
        $q1 = MchatQuestion::where('officialItem', 1)->first();
        $q5 = MchatQuestion::where('officialItem', 5)->first();

        $this->actingAsAccount($staff)->put("/ngo/questions/{$q1->questionID}", ['questionText' => 'A different first question here?', 'atRiskAnswer' => 'Yes']);
        $this->actingAsAccount($staff)->patch("/ngo/questions/{$q5->questionID}/toggle");
        $this->actingAsAccount($staff)->post('/ngo/questions', ['questionText' => 'Does your child enjoy water play?', 'atRiskAnswer' => 'No']);
        $this->actingAsAccount($staff)->put('/ngo/questions/scoring', ['lowMax' => 1, 'mediumMax' => 5]);

        $this->actingAsAccount($staff)->post('/ngo/questions/reset')->assertSessionHas('success');

        $this->assertSame(config('mchat.questions.1'), $q1->fresh()->questionText);
        $this->assertSame('No', $q1->fresh()->atRiskAnswer);
        $this->assertTrue($q5->fresh()->isActive);
        $this->assertFalse(MchatQuestion::whereNull('officialItem')->first()->isActive);
        $this->assertTrue(app(\App\DataAccess\MchatQuestionDA::class)->isOfficialQuestionnaire());
    }

    public function test_last_visible_question_cannot_be_hidden(): void
    {
        MchatQuestion::where('officialItem', '>', 1)->update(['isActive' => false]);
        $q1 = MchatQuestion::where('officialItem', 1)->first();

        $this->actingAsAccount($this->staff())->patch("/ngo/questions/{$q1->questionID}/toggle")->assertSessionHasErrors('questions');
        $this->assertTrue($q1->fresh()->isActive);
    }

    private function staff(): User
    {
        return $this->createAccount(User::ROLE_NGO_STAFF);
    }
}
