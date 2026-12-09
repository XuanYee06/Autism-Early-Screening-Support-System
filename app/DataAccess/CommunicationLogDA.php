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
}
