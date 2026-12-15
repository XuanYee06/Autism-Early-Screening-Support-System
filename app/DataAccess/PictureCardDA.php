<?php

namespace App\DataAccess;

use App\Models\PictureCard;
use Illuminate\Database\Eloquent\Collection;

/** Data Access Layer – PictureCardDA (P003, Table 4.14). Reads and writes `picture_cards`. */
class PictureCardDA
{
    /** Default cards plus this parent's own custom cards in one category. */
    public function getCardsByCategory(string $categoryName, int $parentID): Collection
    {
        return PictureCard::where('categoryName', $categoryName)
            ->where(function ($q) use ($parentID) {
                $q->where('isCustom', false)->orWhere('parentID', $parentID);
            })
            ->orderBy('isCustom')
            ->orderBy('cardID')
            ->get();
    }

    /** INSERT a card and return the generated cardID. */
    public function insertCard(array $cardDetails): int
    {
        $card = PictureCard::create($cardDetails);

        return (int) $card->cardID;
    }

    public function findById(int $cardID): ?PictureCard
    {
        return PictureCard::find($cardID);
    }

    /**
     * Inserts any default card from config/aac_cards.php that is missing and
     * returns how many were added. Used by PictureCardSeeder and, as a safety net,
     * by the AAC board: if the database was migrated without --seed the board
     * would otherwise be empty.
     */
    public function ensureDefaultCards(): int
    {
        $defaults = (array) config('aac_cards', []);
        if (PictureCard::where('isCustom', false)->count() >= count($defaults)) {
            return 0;
        }

        $added = 0;
        foreach ($defaults as [$category, $name, $speech, $image]) {
            $card = PictureCard::firstOrCreate(
                ['cardName' => $name, 'categoryName' => $category, 'isCustom' => false],
                [
                    'parentID' => null,
                    'imageURL' => '/images/aac/' . $image . '.svg',
                    'audioPrompt' => 'web-speech',
                    'speechText' => $speech,
                ]
            );
            $added += $card->wasRecentlyCreated ? 1 : 0;
        }

        return $added;
    }
}
