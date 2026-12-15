<?php

namespace App\DataAccess;

use App\Models\ScreeningResult;
use Illuminate\Database\Eloquent\Collection;

/** Data Access Layer – ScreeningResultDA (P002, Table 4.11). Reads and writes `screening_results`. */
class ScreeningResultDA
{
    /** INSERT the result and return the generated screeningResultID. */
    public function insertResult(ScreeningResult $result): int
    {
        $result->save();

        return (int) $result->screeningResultID;
    }

    public function findByTest(int $testID): ?ScreeningResult
    {
        return ScreeningResult::where('testID', $testID)->first();
    }

    /** All results (empty collection if none). Used by AnalyticsController (UC07). */
    public function findAll(): Collection
    {
        return ScreeningResult::all();
    }

    /**
     * Finds the latest screening result for each child.
     * Returns only children whose latest result is MEDIUM or HIGH.
     * Includes child and parent information for the NGO Analytics page.
     */
    public function findLatestMediumOrHighResults(): Collection
    {
        return ScreeningResult::with(['child.parent'])
            ->orderByDesc('reportDate')
            ->orderByDesc('screeningResultID')
            ->get()
            ->unique('childID')
            ->filter(function ($result) {
                return in_array($result->riskLevel, ['MEDIUM', 'HIGH'], true);
            })
            ->values();
    }


    /** UPDATE followUpCount. True if the row was saved. */
    public function updateFollowUpCount(ScreeningResult $result): bool
    {
        return ScreeningResult::where('screeningResultID', $result->screeningResultID)
            ->update(['followUpCount' => $result->followUpCount]) === 1;
    }

    /**
     * Medium/High results that are due for another reminder: fewer than
     * $maxFollowUps reminders and the last one older than $days days.
     * Used by the follow-up scheduler (UC08).
     */
    public function findDueForFollowUp(int $maxFollowUps, int $days): Collection
    {
        $cutoff = now()->subDays($days);

        return ScreeningResult::whereIn('riskLevel', ['MEDIUM', 'HIGH'])
            ->where('followUpCount', '>=', 1)
            ->where('followUpCount', '<', $maxFollowUps)
            ->whereNotExists(function ($q) use ($cutoff) {
                $q->selectRaw('1')->from('notifications')
                    ->whereColumn('notifications.screeningResultID', 'screening_results.screeningResultID')
                    ->where('notifications.createdDate', '>', $cutoff);
            })
            ->get();
    }
}
