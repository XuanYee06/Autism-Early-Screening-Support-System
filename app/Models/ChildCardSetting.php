<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** AAC board personalisation: a card marked favourite or hidden on one child's board. */
class ChildCardSetting extends Model
{
    protected $table = 'child_card_settings';
    protected $primaryKey = 'settingID';
    public $timestamps = false;

    protected $fillable = ['childID', 'cardID', 'isFavourite', 'isHidden'];

    protected $casts = [
        'isFavourite' => 'boolean',
        'isHidden' => 'boolean',
    ];
}
