<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Domain Layer – <<entity>> CommunicationBoard (P003, Section 5.2.5). One AAC board per child. */
class CommunicationBoard extends Model
{
    protected $table = 'communication_boards';
    protected $primaryKey = 'boardID';
    public $timestamps = false;

    protected $fillable = ['boardName', 'childID', 'parentID'];
}
