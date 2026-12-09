<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domain Layer – <<entity>> Child (P001 User Management)
 *
 * Child profile in JKM BPPOKU (Pindaan 2019) Bahagian A format, linked to one
 * parent (UC02). Other subsystems use it to link screening results and
 * communication logs to the right child.
 */
class Child extends Model
{
    protected $table = 'children';
    protected $primaryKey = 'childID';
    public $timestamps = false;

    protected $fillable = [
        'parentID',
        'childName',
        'ic',
        'dateOfBirth',
        'gender',
        'address',
        'relationship',
    ];

    protected $casts = [
        'dateOfBirth' => 'date',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parentID', 'userID');
    }

    /** Sets all BPPOKU fields of a new profile. parentID is set by the controller. */
    public function createProfile(array $details): void
    {
        $this->childName = trim($details['childName']);
        $this->ic = $details['ic'];
        $this->dateOfBirth = $details['dateOfBirth'];
        $this->gender = $details['gender'];
        $this->address = trim($details['address']);
        $this->relationship = $details['relationship'];
    }

    /**
     * Updates the editable fields. IC, date of birth and gender identify the
     * child and are locked after the profile is created.
     */
    public function updateDetails(string $childName, string $address, string $relationship): bool
    {
        if (trim($childName) === '' || trim($address) === '' || trim($relationship) === '') {
            return false;
        }

        $this->childName = trim($childName);
        $this->address = trim($address);
        $this->relationship = $relationship;

        return true;
    }

    /** True if this profile was registered by the given parent. */
    public function isOwnedBy($parentID): bool
    {
        return (int) $this->parentID === (int) $parentID;
    }

    /** Age in completed months, used by the Screening subsystem (18–24 month check in US003). */
    public function getAgeInMonths(?\DateTimeInterface $onDate = null): int
    {
        $onDate = $onDate ?? now();
        $dob = $this->dateOfBirth;

        $months = ((int) $onDate->format('Y') - (int) $dob->format('Y')) * 12
            + ((int) $onDate->format('n') - (int) $dob->format('n'));

        if ((int) $onDate->format('j') < (int) $dob->format('j')) {
            $months--;
        }

        return max(0, $months);
    }
}
