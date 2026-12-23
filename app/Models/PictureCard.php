<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Domain Layer – <<entity>> PictureCard (P003, Section 5.2.6)
 *
 * Default cards (isCustom = false, parentID = NULL) are seen by every parent.
 * Custom cards (isCustom = true) are seen only by the parent who uploaded them,
 * on all of their children's boards, or on one child's board if childID is set.
 * Removing a custom card only hides it (deletedAt), so the history keeps working.
 */
class PictureCard extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'deletedAt';

    protected $table = 'picture_cards';
    protected $primaryKey = 'cardID';
    public $timestamps = false;

    protected $fillable = [
        'parentID', 'cardName', 'categoryName', 'imageURL', 'audioPrompt', 'speechText', 'isCustom', 'childID',
    ];

    protected $casts = ['isCustom' => 'boolean'];

    public function isVisibleTo(int $parentID): bool
    {
        return ! $this->isCustom || (int) $this->parentID === $parentID;
    }

    /** True if the card can be shown on this child's board. */
    public function isVisibleOnBoard(Child $child): bool
    {
        if (! $this->isVisibleTo((int) $child->parentID)) {
            return false;
        }

        return $this->childID === null || (int) $this->childID === (int) $child->childID;
    }

    /** A custom card the parent may edit or remove. */
    public function isOwnedBy(int $parentID): bool
    {
        return $this->isCustom && (int) $this->parentID === $parentID;
    }
}
