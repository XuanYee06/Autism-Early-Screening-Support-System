<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Domain Layer – <<entity>> TherapistAssignment: a child tracked by a therapist. */
class TherapistAssignment extends Model
{
    protected $table = 'child_therapist_assignments';
    protected $primaryKey = 'assignmentID';
    public $timestamps = false;

    protected $fillable = ['childID', 'therapistID', 'assignedBy', 'assignedAt', 'endedAt', 'notes'];

    protected $casts = [
        'assignedAt' => 'datetime',
        'endedAt' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(Therapist::class, 'therapistID', 'therapistID');
    }
}
