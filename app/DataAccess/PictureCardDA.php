<?php

namespace App\DataAccess;

use App\Models\Child;
use App\Models\ChildCardSetting;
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

    // ------------------------------------------------ personalised board (one per child)

    /**
     * Every card on this child's board (default cards, the parent's custom cards for all
     * children, and custom cards only for this child), each with isFavourite / isHidden
     * set from child_card_settings. Removed (soft-deleted) cards are left out.
     */
    public function boardCards(Child $child): Collection
    {
        $cards = PictureCard::where(function ($q) use ($child) {
            $q->where('isCustom', false)
                ->orWhere(function ($q) use ($child) {
                    $q->where('parentID', $child->parentID)
                        ->where(fn ($q) => $q->whereNull('childID')->orWhere('childID', $child->childID));
                });
        })->orderBy('isCustom')->orderBy('cardID')->get();

        $settings = ChildCardSetting::where('childID', $child->childID)->get()->keyBy('cardID');
        foreach ($cards as $card) {
            $setting = $settings->get($card->cardID);
            $card->setAttribute('isFavourite', (bool) $setting?->isFavourite);
            $card->setAttribute('isHidden', (bool) $setting?->isHidden);
        }

        return $cards;
    }

    /** Marks or unmarks a card as a favourite on one child's board. Returns the new value. */
    public function setFavourite(Child $child, PictureCard $card, bool $favourite): bool
    {
        $this->setting($child, $card)->fill(['isFavourite' => $favourite])->save();

        return $favourite;
    }

    /** Hides or shows a card on one child's board. Returns the new value. */
    public function setHidden(Child $child, PictureCard $card, bool $hidden): bool
    {
        $this->setting($child, $card)->fill(['isHidden' => $hidden])->save();

        return $hidden;
    }

    public function settingFor(Child $child, PictureCard $card): ?ChildCardSetting
    {
        return ChildCardSetting::where('childID', $child->childID)->where('cardID', $card->cardID)->first();
    }

    /** The parent's own custom cards (not removed), newest first. */
    public function customCardsOf(int $parentID): Collection
    {
        return PictureCard::where('isCustom', true)->where('parentID', $parentID)->orderByDesc('cardID')->get();
    }

    public function updateCard(PictureCard $card, array $details): bool
    {
        return $card->fill($details)->save();
    }

    /** Removes a custom card from every board. The row is kept (deletedAt) so old history still shows the name. */
    public function removeCard(PictureCard $card): bool
    {
        return (bool) $card->delete();
    }

    private function setting(Child $child, PictureCard $card): ChildCardSetting
    {
        return ChildCardSetting::firstOrNew(['childID' => $child->childID, 'cardID' => $card->cardID]);
    }
}
