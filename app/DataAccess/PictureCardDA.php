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
}
