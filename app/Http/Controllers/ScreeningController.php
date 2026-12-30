<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\DataAccess\MchatQuestionDA;
use App\DataAccess\ScreeningResultDA;
use App\DataAccess\ScreeningTestDA;
use App\Models\Child;
use App\Models\ScreeningResult;
use App\Models\ScreeningTest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> ScreeningController (P002 Screening, UC03 / UC04)
 *
 * Runs behind jwt:PARENT. Method names follow Table 4.12 and the flow follows
 * SD004 (select child and start), SD005 (submit answers) and SD006 (view result).
 */
class ScreeningController extends Controller
{
    public const SAVE_ERROR = 'The test could not be saved. Please submit again.';
    public const RESULT_ERROR = 'The result cannot be displayed. Please try again.';
    public const REMINDER_ERROR = 'The follow-up reminder could not be created. Your result is still saved on your dashboard.';
    public const NO_QUESTIONS = 'The screening questionnaire is not available right now. Please try again later.';

    public function __construct(
        private ChildDA $childDA,
        private ScreeningTestDA $testDA,
        private ScreeningResultDA $resultDA,
        private NotificationController $notificationController,
        private MchatQuestionDA $questionDA,
    ) {
    }

    /** ChildSelectionPage (Figure 6.2.2.1). */
    public function displayChildList(Request $request): View|RedirectResponse
    {
        $children = $this->childDA->findByParent($this->parentID($request));

        if ($children->isEmpty()) {
            return redirect()->route('children.create')
                ->withErrors(['child' => __('Please register a child profile first')]);
        }

        return view('screening.children', [
            'children' => $children,
            'minAge' => config('aesss.mchat_min_months'),
            'maxAge' => config('aesss.mchat_max_months'),
        ]);
    }

    /** MchatQuestionnairePage (Figure 6.2.2.2), or a message if the test cannot start. */
    public function startTest(Request $request, int $childID): View|RedirectResponse
    {
        $child = $this->ownChild($childID, $this->parentID($request));
        if ($child === null) {
            return redirect()->route('screening.index')->withErrors(['child' => __('Child not found')]);
        }

        if (! $this->isAgeEligible($child->getAgeInMonths(now()))) {
            return redirect()->route('screening.index')->withErrors(['child' => $child->Cname . ' cannot do the screening. ' . $child->screeningEligibilityText() . '.']);
        }

        if ($this->getQuestions()->isEmpty()) {
            return redirect()->route('screening.index')->withErrors(['child' => self::NO_QUESTIONS]);
        }

        return $this->questionnaire($child);
    }

    public function isAgeEligible(int $ageInMonths): bool
    {
        return $ageInMonths >= (int) config('aesss.mchat_min_months')
            && $ageInMonths <= (int) config('aesss.mchat_max_months');
    }

    /** The questions parents answer, in order (the 20 M-CHAT-R items unless NGO staff changed them). */
    public function getQuestions(): Collection
    {
        return $this->questionDA->getActiveQuestions();
    }

    /** SD005: score the answers, save the test and the result, then show the result. */
    public function submitTest(Request $request, int $childID): View|RedirectResponse
    {
        $parentID = $this->parentID($request);
        $child = $this->ownChild($childID, $parentID);
        if ($child === null) {
            return redirect()->route('screening.index')->withErrors(['child' => __('Child not found')]);
        }

        if (! $this->isAgeEligible($child->getAgeInMonths(now()))) {
            return redirect()->route('screening.index')->withErrors(['child' => $child->Cname . ' cannot do the screening. ' . $child->screeningEligibilityText() . '.']);
        }

        $questions = $this->getQuestions();
        if ($questions->isEmpty()) {
            return redirect()->route('screening.index')->withErrors(['child' => self::NO_QUESTIONS]);
        }

        $answers = (array) $request->input('answers', []);
        $test = $this->buildTest($parentID, $child, $answers, $questions);

        $unanswered = $test->getUnansweredQuestions();
        if ($unanswered !== []) {
            // US003 A2: warn, highlight the unanswered questions and keep the answers.
            return $this->questionnaire($child, $answers, $unanswered);
        }

        $test->calculateScore();
        $test->determineRiskLevel();

        $testID = $this->saveTestAndResult($test);
        if ($testID === null) {
            // US003 E1: keep the answers on the screen and show no result.
            return $this->questionnaire($child, $answers, [], self::SAVE_ERROR);
        }

        // Redirect so a page refresh does not submit the test again.
        return redirect()->route('screening.result', $testID);
    }

    public function buildTest(int $parentID, Child $child, array $answers, ?iterable $questions = null): ScreeningTest
    {
        $test = new ScreeningTest();
        $test->createTest($parentID, $child);
        $test->recordAnswers($answers, $questions);

        return $test;
    }

    /** Saves the test and its result in one transaction. Returns the testID, or null on failure. */
    public function saveTestAndResult(ScreeningTest $test): ?int
    {
        try {
            return DB::transaction(function () use ($test) {
                $testID = $this->testDA->insertTest($test);
                $test->testID = $testID;

                $result = new ScreeningResult();
                $result->createFromTest($test);
                $result->generateSummary((int) $test->childAgeInMonths);
                $this->resultDA->insertResult($result);

                return $testID;
            });
        } catch (\Throwable $e) {
            Log::error('Screening test could not be saved', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /** RiskResultPage (Figure 6.2.2.4). Triggers the first reminder for Medium/High risk. */
    public function displayRiskResult(Request $request, int $testID): View|RedirectResponse
    {
        $parentID = $this->parentID($request);

        try {
            $test = $this->testDA->findById($testID);
            $result = $this->resultDA->findByTest($testID);
        } catch (\Throwable $e) {
            $test = $result = null;
        }

        if ($test === null || $result === null || (int) $test->parentID !== $parentID) {
            return redirect()->route('screening.index')->withErrors(['child' => self::RESULT_ERROR]);
        }

        $reminderError = null;
        if ($result->needsReminder() && (int) $result->followUpCount === 0) {
            if (! $this->triggerReminder($result)) {
                $reminderError = self::REMINDER_ERROR;
            }
        }

        return view('screening.result', [
            'test' => $test,
            'result' => $result,
            'child' => $test->child,
            'reminderError' => $reminderError,
        ]);
    }

    /** Asks P004 to create the reminder, then counts it. False if it could not be created. */
    public function triggerReminder(ScreeningResult $result): bool
    {
        if (! $this->notificationController->processScreeningResult($result)) {
            return false;
        }

        $result->increaseFollowUpCount();

        return $this->resultDA->updateFollowUpCount($result);
    }

    // -------------------------------------------------------------- helpers

    private function questionnaire(Child $child, array $answers = [], array $unanswered = [], ?string $error = null): View
    {
        return view('screening.questionnaire', [
            'child' => $child,
            'questions' => $this->getQuestions(),
            'isOfficial' => $this->questionDA->isOfficialQuestionnaire(),
            'answers' => $answers,
            'unanswered' => $unanswered,
            'error' => $error,
        ]);
    }

    private function ownChild(int $childID, int $parentID): ?Child
    {
        $child = $this->childDA->findById($childID);

        return ($child !== null && $child->isOwnedBy($parentID)) ? $child : null;
    }

    private function ageMessage(): string
    {
        return sprintf('The M-CHAT-R is intended for children aged %d to %d months',
            config('aesss.mchat_min_months'), config('aesss.mchat_max_months'));
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
