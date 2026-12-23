<?php

namespace App\DataAccess;

use App\Models\CommunicationLog;
use App\Models\PictureCard;
use Illuminate\Database\Eloquent\Collection;

/** Data Access Layer – CommunicationLogDA (P003, Table 4.15). Reads and writes `communication_logs`. */
class CommunicationLogDA
{
    /** INSERT one tap and return the generated logID. */
    public function createLogEntry(int $childID, int $parentID, PictureCard $card, \DateTimeInterface $clickTimestamp): int
    {
        $log = CommunicationLog::create([
            'childID' => $childID,
            'parentID' => $parentID,
            'cardID' => $card->cardID,
            'cardName' => $card->cardName,
            'categoryName' => $card->categoryName,
            'clickTimestamp' => $clickTimestamp,
            'dateLogged' => $clickTimestamp->format('Y-m-d'),
        ]);

        return (int) $log->logID;
    }

    /** Taps of one child on one day, earliest first (empty collection if none). */
    public function retrieveLogs(int $childID, string $date): Collection
    {
        return CommunicationLog::where('childID', $childID)
            ->whereDate('dateLogged', $date)
            ->orderBy('clickTimestamp')
            ->get();
    }

    /** The cards this child tapped most in the last $days days: [cardID => taps], most used first. */
    public function frequentCardIDs(int $childID, int $days = 30, int $limit = 8): array
    {
        return CommunicationLog::where('childID', $childID)
            ->where('clickTimestamp', '>=', now()->subDays($days))
            ->selectRaw('cardID, COUNT(*) as taps')
            ->groupBy('cardID')
            ->orderByDesc('taps')
            ->limit($limit)
            ->pluck('taps', 'cardID')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
