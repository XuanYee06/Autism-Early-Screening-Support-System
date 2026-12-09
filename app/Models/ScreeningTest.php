<?php

namespace App\Models;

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
    public const QUESTION_COUNT = 20;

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
     * Stores the 20 answers in question order. $answers is keyed by question
     * number (1–20); a missing answer is stored as null so it can be reported.
     */
    public function recordAnswers(array $answers): void
    {
        $list = [];
        for ($n = 1; $n <= self::QUESTION_COUNT; $n++) {
            $value = $answers[$n] ?? null;
            $list[] = in_array($value, ['Yes', 'No'], true) ? $value : null;
        }

        $this->questionAnswers = $list;
        $this->dateTaken = now();
    }

    /** Question numbers that are not answered with "Yes" or "No" (empty if all 20 are). */
    public function getUnansweredQuestions(): array
    {
        $answers = $this->questionAnswers ?? [];
        $unanswered = [];
        for ($n = 1; $n <= self::QUESTION_COUNT; $n++) {
            if (! in_array($answers[$n - 1] ?? null, ['Yes', 'No'], true)) {
                $unanswered[] = $n;
            }
        }

        return $unanswered;
    }

    /** Official M-CHAT-R scoring: "Yes" scores on items 2, 5 and 12; "No" scores on the rest. */
    public function calculateScore(): int
    {
        $reverse = (array) config('mchat.reverse_items', [2, 5, 12]);
        $answers = $this->questionAnswers ?? [];
        $score = 0;

        for ($n = 1; $n <= self::QUESTION_COUNT; $n++) {
            $answer = $answers[$n - 1] ?? null;
            if (in_array($n, $reverse, true) ? $answer === 'Yes' : $answer === 'No') {
                $score++;
            }
        }

        $this->totalScore = $score;

        return $score;
    }

    /** 0–2 Low, 3–7 Medium, 8–20 High. */
    public function determineRiskLevel(): string
    {
        $score = (int) $this->totalScore;

        $this->riskLevel = match (true) {
            $score <= 2 => self::LOW,
            $score <= 7 => self::MEDIUM,
            default => self::HIGH,
        };

        return $this->riskLevel;
    }
}
