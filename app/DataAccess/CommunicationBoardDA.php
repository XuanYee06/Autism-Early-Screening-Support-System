<?php

namespace App\DataAccess;

use App\Models\Child;
use App\Models\CommunicationBoard;

/** Data Access Layer – CommunicationBoardDA (P003). Reads and writes `communication_boards`. */
class CommunicationBoardDA
{
    /** The child's board; created the first time the board is opened. */
    public function findOrCreateForChild(Child $child): CommunicationBoard
    {
        return CommunicationBoard::firstOrCreate(
            ['childID' => $child->childID],
            ['boardName' => $child->childName . "'s board", 'parentID' => $child->parentID]
        );
    }
}
