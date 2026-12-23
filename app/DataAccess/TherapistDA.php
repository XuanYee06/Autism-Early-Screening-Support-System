<?php

namespace App\DataAccess;

use App\Models\Child;
use App\Models\Therapist;
use App\Models\TherapistAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Data Access Layer – TherapistDA. Reads and writes `therapists` and `child_therapist_assignments`. */
class TherapistDA
{
    /** All therapists with their current caseload (activeCases). */
    public function findAll(): Collection
    {
        return Therapist::withCount(['assignments as activeCases' => fn ($q) => $q->whereNull('endedAt')])
            ->orderByDesc('isActive')
            ->orderBy('fullName')
            ->get();
    }

    /** Active therapists, for the "assign" drop-downs. */
    public function findActive(): Collection
    {
        return Therapist::where('isActive', true)
            ->withCount(['assignments as activeCases' => fn ($q) => $q->whereNull('endedAt')])
            ->orderBy('fullName')
            ->get();
    }

    public function findById(int $therapistID): ?Therapist
    {
        return Therapist::find($therapistID);
    }

    public function insertTherapist(array $details, int $staffID): Therapist
    {
        return Therapist::create($details + ['createdBy' => $staffID, 'createdAt' => now(), 'isActive' => true]);
    }

    public function updateTherapist(Therapist $therapist, array $details): bool
    {
        return $therapist->fill($details)->save();
    }

    public function setActive(Therapist $therapist, bool $active): bool
    {
        $therapist->isActive = $active;

        return $therapist->save();
    }

    /**
     * Assigns the child to the therapist. An earlier open assignment of the
     * child is ended first, so a child has one therapist at a time.
     */
    public function assign(Child $child, Therapist $therapist, int $staffID, ?string $notes = null): TherapistAssignment
    {
        return DB::transaction(function () use ($child, $therapist, $staffID, $notes) {
            $open = TherapistAssignment::where('childID', $child->childID)->whereNull('endedAt')->first();
            if ($open && (int) $open->therapistID === (int) $therapist->therapistID) {
                return $open;                        // already with this therapist
            }
            TherapistAssignment::where('childID', $child->childID)->whereNull('endedAt')->update(['endedAt' => now()]);

            return TherapistAssignment::create([
                'childID' => $child->childID,
                'therapistID' => $therapist->therapistID,
                'assignedBy' => $staffID,
                'assignedAt' => now(),
                'notes' => $notes,
            ]);
        });
    }

    /** Ends the child's open assignment. True if there was one. */
    public function unassign(Child $child): bool
    {
        return TherapistAssignment::where('childID', $child->childID)->whereNull('endedAt')->update(['endedAt' => now()]) > 0;
    }

    /** Assignment history of a child, newest first. */
    public function historyForChild(int $childID): Collection
    {
        return TherapistAssignment::with('therapist')->where('childID', $childID)->orderByDesc('assignedAt')->orderByDesc('assignmentID')->get();
    }
}
