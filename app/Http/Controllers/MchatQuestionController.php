<?php

namespace App\Http\Controllers;

use App\DataAccess\MchatQuestionDA;
use App\Models\MchatQuestion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> MchatQuestionController (P002 Screening, NGO side)
 *
 * Runs behind jwt:NGO_STAFF. NGO staff can reword, translate, add, hide, reorder
 * and delete questions, and change the risk cut-offs. Parents always answer the
 * current active questions. Every saved test keeps a copy of the questions it
 * was answered with, so editing never changes an old result.
 */
class MchatQuestionController extends Controller
{
    public const SAVE_ERROR = 'The change could not be saved. Please try again.';

    public function __construct(private MchatQuestionDA $questionDA)
    {
    }

    /** Question list with the risk cut-offs. */
    public function listQuestions(): View
    {
        $questions = $this->questionDA->getAllQuestions();
        $settings = $this->questionDA->getSettings();
        $activeCount = $questions->where('isActive', true)->count();

        return view('ngo.questions.index', [
            'questions' => $questions,
            'settings' => $settings,
            'activeCount' => $activeCount,
            'isOfficial' => $this->questionDA->isOfficialQuestionnaire(),
            'cutOffProblem' => $this->cutOffProblem($settings->lowMax, $settings->mediumMax, $activeCount),
        ]);
    }

    public function showAddForm(): View
    {
        return view('ngo.questions.form', ['question' => new MchatQuestion(['atRiskAnswer' => 'No'])]);
    }

    public function addQuestion(Request $request): RedirectResponse
    {
        $details = $this->validateQuestion($request);
        if ($details instanceof RedirectResponse) {
            return $details;
        }

        try {
            $this->questionDA->insertQuestion($details, $this->staffID($request));
        } catch (\Throwable $e) {
            Log::error('M-CHAT-R question could not be added', ['error' => $e->getMessage()]);

            return back()->withErrors(['questionText' => self::SAVE_ERROR])->withInput();
        }

        return redirect()->route('ngo.questions.index')->with('success', __('Question added. Parents will see it in their next screening.'));
    }

    public function showEditForm(int $questionID): View
    {
        return view('ngo.questions.form', ['question' => $this->questionOrFail($questionID)]);
    }

    public function editQuestion(Request $request, int $questionID): RedirectResponse
    {
        $question = $this->questionOrFail($questionID);
        $details = $this->validateQuestion($request);
        if ($details instanceof RedirectResponse) {
            return $details;
        }

        if (! $this->questionDA->updateQuestion($question, $details, $this->staffID($request))) {
            return back()->withErrors(['questionText' => self::SAVE_ERROR])->withInput();
        }

        return redirect()->route('ngo.questions.index')->with('success', __('Question updated.'));
    }

    /** Hide a question from parents, or show it again. */
    public function toggleQuestion(Request $request, int $questionID): RedirectResponse
    {
        $question = $this->questionOrFail($questionID);

        if ($question->isActive && $this->questionDA->getActiveQuestions()->count() <= 1) {
            return back()->withErrors(['questions' => __('At least one question must stay visible to parents.')]);
        }

        $this->questionDA->setActive($question, ! $question->isActive, $this->staffID($request));

        return back()->with('success', $question->isActive ? 'Question is now shown to parents.' : 'Question hidden from parents.');
    }

    public function moveQuestion(Request $request, int $questionID): RedirectResponse
    {
        $direction = $request->input('direction');
        abort_unless(in_array($direction, ['up', 'down'], true), 400);

        $this->questionDA->move($this->questionOrFail($questionID), $direction, $this->staffID($request));

        return back();
    }

    public function deleteQuestion(int $questionID): RedirectResponse
    {
        $question = $this->questionOrFail($questionID);

        if ($question->isOfficial()) {
            return back()->withErrors(['questions' => __('Official M-CHAT-R items cannot be deleted. Hide the question instead.')]);
        }
        if ($question->isActive && $this->questionDA->getActiveQuestions()->count() <= 1) {
            return back()->withErrors(['questions' => __('At least one question must stay visible to parents.')]);
        }

        $this->questionDA->deleteQuestion($question);

        return back()->with('success', __('Question deleted. Past results are not affected.'));
    }

    /** Risk cut-offs: Low up to lowMax, Medium up to mediumMax, High above. */
    public function updateScoring(Request $request): RedirectResponse
    {
        $activeCount = $this->questionDA->getActiveQuestions()->count();

        $validator = Validator::make($request->only('lowMax', 'mediumMax'), [
            'lowMax' => ['required', 'integer', 'min:0', 'max:255'],
            'mediumMax' => ['required', 'integer', 'min:0', 'max:255'],
        ], ['required' => __('This field is required'), 'integer' => 'Please enter a whole number']);

        $validator->after(function ($v) use ($request, $activeCount) {
            if ($v->errors()->isEmpty()) {
                $problem = $this->cutOffProblem((int) $request->input('lowMax'), (int) $request->input('mediumMax'), $activeCount);
                if ($problem !== null) {
                    $v->errors()->add('mediumMax', $problem);
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $this->questionDA->updateSettings((int) $request->input('lowMax'), (int) $request->input('mediumMax'), $this->staffID($request));

        return back()->with('success', __('Risk cut-offs saved.'));
    }

    public function resetToOfficial(Request $request): RedirectResponse
    {
        try {
            $this->questionDA->resetToOfficial($this->staffID($request));
        } catch (\Throwable $e) {
            Log::error('M-CHAT-R reset failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['questions' => self::SAVE_ERROR]);
        }

        return back()->with('success', __('The official M-CHAT-R questions and cut-offs are restored. Questions added by the NGO are hidden, not deleted.'));
    }

    // -------------------------------------------------------------- helpers

    /** Returns the cleaned details, or a redirect back with the errors. */
    private function validateQuestion(Request $request): array|RedirectResponse
    {
        $validator = Validator::make($request->only('questionText', 'questionText_ms', 'questionText_zh', 'atRiskAnswer'), [
            'questionText' => ['required', 'string', 'min:10', 'max:500'],
            'questionText_ms' => ['nullable', 'string', 'max:500'],
            'questionText_zh' => ['nullable', 'string', 'max:500'],
            'atRiskAnswer' => ['required', 'in:Yes,No'],
        ], [
            'required' => __('This field is required'),
            'questionText.min' => __('The question must be at least 10 characters long'),
            'atRiskAnswer.in' => __('Please choose Yes or No'),
        ], [
            'questionText' => 'question (English)',
            'questionText_ms' => 'Bahasa Melayu text',
            'questionText_zh' => 'Chinese text',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

        return [
            'questionText' => trim($request->input('questionText')),
            'questionText_ms' => $clean($request->input('questionText_ms')),
            'questionText_zh' => $clean($request->input('questionText_zh')),
            'atRiskAnswer' => $request->input('atRiskAnswer'),
        ];
    }

    /** A message if the cut-offs do not leave room for all three risk levels, else null. */
    private function cutOffProblem(int $lowMax, int $mediumMax, int $activeCount): ?string
    {
        if ($mediumMax <= $lowMax) {
            return 'The Medium upper score must be higher than the Low upper score.';
        }
        if ($mediumMax >= $activeCount) {
            return "With {$activeCount} questions shown, the highest possible score is {$activeCount}, so the Medium upper score must be below {$activeCount} for High risk to be possible.";
        }

        return null;
    }

    private function questionOrFail(int $questionID): MchatQuestion
    {
        $question = $this->questionDA->findById($questionID);
        abort_if($question === null, 404, 'Question not found');

        return $question;
    }

    private function staffID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
