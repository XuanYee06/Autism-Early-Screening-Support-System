<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Domain Layer – <<entity>> MchatSetting (P002 Screening, edited by NGO staff)
 *
 * Single row with the risk cut-offs: a score up to lowMax is Low, up to
 * mediumMax is Medium, and anything above is High.
 */
class MchatSetting extends Model
{
    protected $table = 'mchat_settings';
    protected $primaryKey = 'settingID';
    public $timestamps = false;

    protected $fillable = ['lowMax', 'mediumMax', 'updatedBy', 'updatedAt'];

    protected $casts = [
        'lowMax' => 'integer',
        'mediumMax' => 'integer',
        'updatedAt' => 'datetime',
    ];

    public function isOfficial(): bool
    {
        return $this->lowMax === (int) config('mchat.low_max', 2)
            && $this->mediumMax === (int) config('mchat.medium_max', 7);
    }
}
