<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Domain Layer – <<entity>> CommunicationLog (P003, Section 5.2.7). One row per card tap. */
class CommunicationLog extends Model
{
    protected $table = 'communication_logs';
    protected $primaryKey = 'logID';
    public $timestamps = false;

    protected $fillable = [
        'childID', 'parentID', 'cardID', 'cardName', 'categoryName', 'clickTimestamp', 'dateLogged',
    ];

    protected $casts = [
        'clickTimestamp' => 'datetime',
        'dateLogged' => 'date',
    ];

    /** Table 4.16: the log details for display. */
    public function getLogDetails(): array
    {
        return [
            'logID' => $this->logID,
            'childID' => $this->childID,
            'parentID' => $this->parentID,
            'cardID' => $this->cardID,
            'cardName' => $this->cardName,
            'categoryName' => $this->categoryName,
            'clickTimestamp' => $this->clickTimestamp,
            'dateLogged' => $this->dateLogged,
        ];
    }
}
