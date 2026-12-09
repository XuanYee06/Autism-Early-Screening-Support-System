<?php

namespace Tests\Feature;

use App\Http\Controllers\ScreeningController;
use App\Models\Notification;
use App\Models\ScreeningResult;
use App\Models\ScreeningTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** P002 Screening (UC03, UC04). Run with: vendor/bin/phpunit --filter=ScreeningSubsystemTest */
class ScreeningSubsystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_scoring_follows_the_m_chat_r_algorithm(): void
    {
        $test = new ScreeningTest();

        $test->recordAnswers($this->answersWithScore(0));
        $this->assertSame(0, $test->calculateScore());
        $this->assertSame('LOW', $test->determineRiskLevel());

        // Items 2, 5 and 12 score on "Yes"; the others on "No".
        $answers = $this->answersWithScore(0);
        $answers[2] = 'Yes';
        $answers[1] = 'No';
        $test->recordAnswers($answers);
        $this->assertSame(2, $test->calculateScore());
        $this->assertSame('LOW', $test->determineRiskLevel());

        foreach ([3 => 'MEDIUM', 7 => 'MEDIUM', 8 => 'HIGH', 20 => 'HIGH'] as $score => $level) {
            $test->recordAnswers($this->answersWithScore($score));
            $this->assertSame($score, $test->calculateScore());
            $this->assertSame($level, $test->determineRiskLevel());
        }
    }

    public function test_unanswered_questions_are_listed(): void
    {
        $answers = $this->answersWithScore(0);
        unset($answers[4], $answers[5]);
        $answers[9] = 'Maybe';

        $test = new ScreeningTest();
        $test->recordAnswers($answers);

        $this->assertSame([4, 5, 9], $test->getUnansweredQuestions());
    }

    public function test_child_list_and_questionnaire_are_shown(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);

        $this->actingAsAccount($parent)->get('/screening')->assertOk()->assertSee('Ilham')->assertSee('Start test');
        $this->actingAsAccount($parent)->get("/screening/{$child->childID}")
            ->assertOk()
            ->assertSee('If you point at something far away')
            ->assertSee('Does your child like movement activities');
    }

    public function test_parent_without_children_is_asked_to_register_one(): void
    {
        $this->actingAsAccount($this->createAccount())->get('/screening')
            ->assertRedirect(route('children.create'))
            ->assertSessionHasErrors(['child' => 'Please register a child profile first']);
    }

    public function test_child_outside_the_age_range_cannot_start(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 10);

        $this->actingAsAccount($parent)->get("/screening/{$child->childID}")
            ->assertRedirect(route('screening.index'))
            ->assertSessionHasErrors('child');
    }

    public function test_incomplete_answers_show_a_warning_and_save_nothing(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $answers = $this->answersWithScore(5);
        unset($answers[4]);

        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $answers])
            ->assertOk()
            ->assertSee('Please answer all 20 questions')
            ->assertSee('Please answer this question.');

        $this->assertDatabaseCount('screening_tests', 0);
    }

    public function test_low_risk_submission_saves_test_and_result_without_reminder(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);

        $response = $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(1)]);
        $test = ScreeningTest::first();
        $response->assertRedirect(route('screening.result', $test->testID));

        $this->assertSame(1, $test->totalScore);
        $this->assertSame('LOW', $test->riskLevel);
        $this->assertSame(20, $test->childAgeInMonths);
        $this->assertCount(20, $test->questionAnswers);

        $result = ScreeningResult::first();
        $this->assertSame($test->testID, $result->testID);
        $this->assertStringContainsString('screen your child again after the second birthday', $result->communicationSummary);
        $this->assertStringContainsString('not a medical diagnosis', $result->communicationSummary);

        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID))
            ->assertOk()->assertSee('Low risk')->assertDontSee('A follow-up reminder has been created');
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_high_risk_result_creates_exactly_one_reminder(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(9)]);
        $test = ScreeningTest::first();

        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID))
            ->assertOk()->assertSee('High risk')->assertSee('A follow-up reminder has been created for you.');
        // Opening the result again does not create a second reminder.
        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID))->assertOk();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, ScreeningResult::first()->followUpCount);
        $this->assertStringContainsString('high risk', Notification::first()->message);
    }

    public function test_parent_cannot_see_another_parents_result_or_screen_their_child(): void
    {
        $owner = $this->createAccount();
        $child = $this->createChildAged($owner, 20);
        $this->actingAsAccount($owner)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore(1)]);
        $test = ScreeningTest::first();

        $other = $this->createAccount();
        $this->actingAsAccount($other)->get(route('screening.result', $test->testID))
            ->assertRedirect(route('screening.index'))
            ->assertSessionHasErrors(['child' => ScreeningController::RESULT_ERROR]);
        $this->actingAsAccount($other)->get("/screening/{$child->childID}")
            ->assertSessionHasErrors(['child' => 'Child not found']);
    }

    public function test_ngo_staff_cannot_open_screening(): void
    {
        $this->actingAsAccount($this->createAccount(User::ROLE_NGO_STAFF))->get('/screening')->assertForbidden();
    }
}
