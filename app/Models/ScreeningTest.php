<?php

namespace App\Models;

use App\DataAccess\MchatQuestionDA;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Domain Layer – <<entity>> ScreeningTest (P002 Screening, UC03)
 *
 * One M-CHAT-R test answered by a parent for a registered child (Section 5.2.3).
 * Method names follow Table 4.8.
 */
class ScreeningTest extends Model
{
    public const LOW = 'LOW';
    public const MEDIUM = 'MEDIUM';
    public const HIGH = 'HIGH';
    public const QUESTION_COUNT = 20;   // official M-CHAT-R; NGO staff can change the live set

    protected $table = 'screening_tests';
    protected $primaryKey = 'testID';
    public $timestamps = false;

    protected $fillable = [
        'parentID', 'childID', 'childAgeInMonths', 'childGender',
        'dateTaken', 'questionAnswers', 'totalScore', 'riskLevel',
    ];

    protected $casts = [
        'dateTaken' => 'datetime',
        'questionAnswers' => 'array',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    public function result(): HasOne
    {
        return $this->hasOne(ScreeningResult::class, 'testID', 'testID');
    }

    /** Copies the parent, the child and the child's age and gender on the test day. */
    public function createTest(int $parentID, Child $child): void
    {
        $this->parentID = $parentID;
        $this->childID = $child->childID;
        $this->childAgeInMonths = $child->getAgeInMonths(now());
        $this->childGender = $child->gender;
    }

    /**
     * Stores the answers for the given questions, in question order.
     * $answers is keyed by questionID. Each entry keeps a copy of the question
     * text and its at-risk answer, so an old test still scores and reads the same
     * after NGO staff edit the questionnaire. A missing answer is stored as null.
     *
     * $questions defaults to the questions parents currently see.
     */
    public function recordAnswers(array $answers, ?iterable $questions = null): void
    {
        $list = [];
        $number = 0;
        foreach ($questions ?? self::currentQuestions() as $question) {
            $value = $answers[$question->questionID] ?? null;
            $list[] = [
                'questionID' => (int) $question->questionID,
                'number' => ++$number,
                'question' => $question->questionText,
                'atRiskAnswer' => $question->atRiskAnswer,
                'answer' => in_array($value, MchatQuestion::ANSWERS, true) ? $value : null,
            ];
        }

        $this->questionAnswers = $list;
        $this->dateTaken = now();
    }

    /** Number of questions in this test (20 for the official M-CHAT-R). */
    public function getQuestionCount(): int
    {
        return count($this->questionAnswers ?? []);
    }

    /** Question numbers (1, 2, …) not answered with "Yes" or "No"; empty if all are. */
    public function getUnansweredQuestions(): array
    {
        $unanswered = [];
        foreach ($this->entries() as $entry) {
            if (! in_array($entry['answer'], MchatQuestion::ANSWERS, true)) {
                $unanswered[] = $entry['number'];
            }
        }

        return $unanswered;
    }

    /** One point for every answer that matches the question's at-risk answer. */
    public function calculateScore(): int
    {
        $score = 0;
        foreach ($this->entries() as $entry) {
            if ($entry['answer'] !== null && $entry['answer'] === $entry['atRiskAnswer']) {
                $score++;
            }
        }

        $this->totalScore = $score;

        return $score;
    }

    /**
     * Official cut-offs: 0–2 Low, 3–7 Medium, 8–20 High. NGO staff can change
     * them at /ngo/questions; without arguments the saved cut-offs are used.
     */
    public function determineRiskLevel(?int $lowMax = null, ?int $mediumMax = null): string
    {
        if ($lowMax === null || $mediumMax === null) {
            [$savedLow, $savedMedium] = self::currentCutOffs();
            $lowMax ??= $savedLow;
            $mediumMax ??= $savedMedium;
        }

        $score = (int) $this->totalScore;

        $this->riskLevel = match (true) {
            $score <= $lowMax => self::LOW,
            $score <= $mediumMax => self::MEDIUM,
            default => self::HIGH,
        };

        return $this->riskLevel;
    }

    // -------------------------------------------------------------- helpers

    /**
     * The stored answers as entries. Tests saved before the questions became
     * editable hold a plain list of 20 "Yes"/"No" values; those are read with
     * the official items and at-risk answers.
     */
    /**
     * Every question of this test with the parent's answer, for the reports:
     * [number, question, answer, atRiskAnswer, isAtRisk]. Older tests that
     * stored only the answers take the question text from config/mchat.php.
     */
    public function answerRows(): array
    {
        $rows = [];
        foreach (array_values($this->questionAnswers ?? []) as $i => $item) {
            if (is_array($item)) {
                $number = (int) ($item['number'] ?? $i + 1);
                $question = (string) ($item['question'] ?? config('mchat.questions.' . $number, 'Question ' . $number));
                $answer = $item['answer'] ?? null;
                $atRisk = $item['atRiskAnswer'] ?? 'No';
            } else {
                $number = $i + 1;
                $question = (string) config('mchat.questions.' . $number, 'Question ' . $number);
                $answer = $item;
                $atRisk = in_array($number, (array) config('mchat.reverse_items', [2, 5, 12]), true) ? 'Yes' : 'No';
            }
            $rows[] = [
                'number' => $number,
                'question' => $question,
                'answer' => $answer,
                'atRiskAnswer' => $atRisk,
                'isAtRisk' => $answer !== null && $answer === $atRisk,
            ];
        }

        return $rows;
    }

    private function entries(): array
    {
        $reverse = (array) config('mchat.reverse_items', [2, 5, 12]);
        $entries = [];
        foreach (array_values($this->questionAnswers ?? []) as $i => $item) {
            if (is_array($item)) {
                $entries[] = [
                    'number' => (int) ($item['number'] ?? $i + 1),
                    'answer' => $item['answer'] ?? null,
                    'atRiskAnswer' => $item['atRiskAnswer'] ?? 'No',
                ];
            } else {
                $n = $i + 1;
                $entries[] = [
                    'number' => $n,
                    'answer' => in_array($item, MchatQuestion::ANSWERS, true) ? $item : null,
                    'atRiskAnswer' => in_array($n, $reverse, true) ? 'Yes' : 'No',
                ];
            }
        }

        return $entries;
    }

    private static function currentQuestions(): iterable
    {
        return app(MchatQuestionDA::class)->getActiveQuestions();
    }

    /** [lowMax, mediumMax] used for new results (for charts and explanations). */
    public static function cutOffs(): array
    {
        return self::currentCutOffs();
    }

    /** [lowMax, mediumMax] from mchat_settings, or the official 2 and 7 if they cannot be read. */
    private static function currentCutOffs(): array
    {
        try {
            $settings = app(MchatQuestionDA::class)->getSettings();

            return [(int) $settings->lowMax, (int) $settings->mediumMax];
        } catch (\Throwable $e) {
            return [(int) config('mchat.low_max', 2), (int) config('mchat.medium_max', 7)];
        }
    }
}
