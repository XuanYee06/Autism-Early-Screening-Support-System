<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Domain Layer – <<entity>> Therapist (NGO)
 *
 * A therapist working with the NGO. NGO staff add therapists and assign
 * children to them; each therapist tracks several children. Therapists work
 * under the NGO and have no AESSS account: NGO staff view each therapist's
 * children, their screening history and the caseload report.
 */
class Therapist extends Model
{
    public const SPECIALISATIONS = [
        'Speech and language therapy',
        'Occupational therapy',
        'Behavioural therapy (ABA)',
        'Clinical psychology',
        'Developmental paediatrics',
        'Special education',
        'Other',
    ];

    protected $table = 'therapists';
    protected $primaryKey = 'therapistID';
    public $timestamps = false;

    protected $fillable = [
        'fullName', 'specialisation', 'email', 'phoneNo', 'centre', 'maxCaseload', 'isActive', 'createdBy', 'createdAt',
    ];

    protected $casts = [
        'isActive' => 'boolean',
        'maxCaseload' => 'integer',
        'createdAt' => 'datetime',
    ];

    /** True if the child is currently assigned to this therapist. */
    public function tracksChild(int $childID): bool
    {
        return $this->assignments()->whereNull('endedAt')->where('childID', $childID)->exists();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TherapistAssignment::class, 'therapistID', 'therapistID');
    }

    /** Children this therapist currently tracks. */
    public function currentChildren(): BelongsToMany
    {
        return $this->belongsToMany(Child::class, 'child_therapist_assignments', 'therapistID', 'childID')
            ->wherePivotNull('endedAt')
            ->withPivot(['assignmentID', 'assignedAt', 'notes']);
    }

    public function caseloadCount(): int
    {
        return $this->assignments()->whereNull('endedAt')->count();
    }

    public function isFull(): bool
    {
        return $this->caseloadCount() >= (int) $this->maxCaseload;
    }
}
