<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Domain Layer – <<entity>> PictureCard (P003, Section 5.2.6)
 *
 * Default cards (isCustom = false, parentID = NULL) are seen by every parent.
 * Custom cards (isCustom = true) are seen only by the parent who uploaded them.
 */
class PictureCard extends Model
{
    protected $table = 'picture_cards';
    protected $primaryKey = 'cardID';
    public $timestamps = false;

    protected $fillable = [
        'parentID', 'cardName', 'categoryName', 'imageURL', 'audioPrompt', 'speechText', 'isCustom',
    ];

    protected $casts = ['isCustom' => 'boolean'];

    public function isVisibleTo(int $parentID): bool
    {
        return ! $this->isCustom || (int) $this->parentID === $parentID;
    }
}
