<?php

namespace App\DataAccess;

use App\Models\Child;
use App\Models\ChildNextOfKin;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data Access Layer – ChildDA (P001 User Management)
 * Reads and writes the `children` table.
 */
class ChildDA
{
    /** INSERT a new child profile and return the generated childID. */
    public function insertChild(Child $child): int
    {
        $child->save();

        return (int) $child->childID;
    }

    public function findById(int $childID): ?Child
    {
        return Child::find($childID);
    }

    /** All children registered by one parent, ordered by dateOfBirth (oldest first). */
    public function findByParent(int $parentID): Collection
    {
        return Child::where('parentID', $parentID)
            ->orderBy('DOB')
            ->get();
    }

    /** Used for the duplicate IC check (US002 E1). */
    public function findByIc(string $ic): ?Child
    {
        return Child::where('childIC', $ic)->first();
    }

    /** Copies the parent's address onto every child of that parent. Returns the number of rows updated. */
    public function syncAddressForParent(int $parentID, string $address): int
    {
        return Child::where('parentID', $parentID)->update(['address' => $address]);
    }
    
    /** UPDATE the child row. Returns true when the save succeeds. */
    public function updateChild(Child $child): bool
    {
        return $child->save();
    }

    /**
     * True if another subsystem already holds records for this child
     * (screening tests, communication logs, ...). The table names are listed in
     * config/aesss.php so P002–P004 can add theirs; tables that do not exist yet
     * are skipped.
     */
    public function hasRelatedRecords(int $childID): bool
    {
        foreach ((array) config('aesss.child_record_tables', []) as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('childID', $childID)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** DELETE the child row. Returns true when a row was removed. */
    public function deleteChild(Child $child): bool
    {
        return (bool) $child->delete();
    }

    /** INSERT or UPDATE the child's BPPOKU next of kin (Maklumat Waris Terdekat). */
    public function saveNextOfKin(Child $child, ChildNextOfKin $nextOfKin): bool
    {
        $nextOfKin->childID = $child->childID;

        return $nextOfKin->save();
    }
}
