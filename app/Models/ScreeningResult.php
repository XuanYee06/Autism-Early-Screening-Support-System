<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domain Layer – <<entity>> ScreeningResult (P002 Screening, UC04)
 *
 * The result record created from a submitted test (Section 5.2.4). Used by the
 * parent's result page, the NGO statistics (UC07) and the reminders (UC08).
 * Method names follow Table 4.9.
 */
class ScreeningResult extends Model
{
    public const DISCLAIMER = 'This is a screening result and not a medical diagnosis.';

    protected $table = 'screening_results';
    protected $primaryKey = 'screeningResultID';
    public $timestamps = false;

    protected $fillable = [
        'testID', 'childID', 'parentID', 'riskLevel',
        'communicationSummary', 'reportDate', 'followUpCount',
    ];

    protected $casts = [
        'reportDate' => 'datetime',
        'followUpCount' => 'integer',
    ];

    /** A new Medium/High result is announced in the NGO notification inbox (StaffAlerts). */
    protected static function booted(): void
    {
        static::created(function (ScreeningResult $result) {
            app(\App\Support\StaffAlerts::class)->newResult($result);
        });
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(ScreeningTest::class, 'testID', 'testID');
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    public function createFromTest(ScreeningTest $test): void
    {
        $this->testID = $test->testID;
        $this->childID = $test->childID;
        $this->parentID = $test->parentID;
        $this->riskLevel = $test->riskLevel;
        $this->reportDate = now();
        $this->followUpCount = 0;
    }

    /** The recommended next steps shown to the parent (US004). */
    public function generateSummary(int $childAgeInMonths): void
    {
        if ($this->riskLevel === ScreeningTest::LOW) {
            $summary = 'The risk level is low. Please continue to monitor your child\'s development.';
            if ($childAgeInMonths < 24) {
                $summary .= ' Please screen your child again after the second birthday.';
            }
        } else {
            $summary = 'A further assessment by a healthcare professional is recommended. Please contact a clinic or a specialist.';
        }

        $this->communicationSummary = $summary . ' ' . self::DISCLAIMER;
    }

    public function needsReminder(): bool
    {
        return in_array($this->riskLevel, [
            ScreeningTest::LOW,
            ScreeningTest::MEDIUM,
            ScreeningTest::HIGH
        ], true);
    }

    public function increaseFollowUpCount(): void
    {
        $this->followUpCount = (int) $this->followUpCount + 1;
    }
}
