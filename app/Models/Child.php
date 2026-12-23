<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    /** Child Mode PIN hash and link token are never sent out with the model. */
    protected $hidden = ['kidPin'];

    protected $fillable = [
        'parentID',
        'CFName',
        'CLName',
        'childIC',
        'DOB',
        'gender',
        'address',
        'relationship',
        // BPPOKU (Pindaan 2019) Bahagian A – see BPPOKU_FIELDS
        ...self::BPPOKU_FIELDS,
    ];

    protected $casts = [
        'DOB' => 'date',
        'numberOfChildren' => 'integer',
        'seekingEmployment' => 'boolean',
    ];

    /**
     * The rest of BPPOKU (Pindaan 2019) Bahagian A for the child as the applicant
     * (Pemohon). The child's name, MyKid, address and the parent's relationship
     * are the existing columns above. Maklumat Waris Terdekat is ChildNextOfKin.
     */
    public const BPPOKU_FIELDS = [
        // Maklumat Peribadi
        'militaryIcNo', 'maritalStatus', 'numberOfChildren',
        'homePhone', 'officePhone', 'mobilePhone', 'email', 'state',
        // Maklumat Pendidikan
        'educationLevel', 'educationLevelOther', 'fieldOfStudy', 'institutionName',
        // Maklumat Pekerjaan
        'employmentSector', 'employmentStatus', 'occupation',
        'employerName', 'employerPhone', 'employerAddress', 'employerCity', 'employerPostcode', 'employerState',
        'incomeRange', 'otherIncomeSource', 'seekingEmployment',
    ];

    /** Cleared when the employment sector is "Not applicable". */
    private const BPPOKU_EMPLOYER_FIELDS = [
        'occupation', 'employerName', 'employerPhone', 'employerAddress',
        'employerCity', 'employerPostcode', 'employerState', 'incomeRange',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parentID', 'userID');
    }

    /** BPPOKU Bahagian A – Maklumat Waris Terdekat. */
    // ------------------------------------------------ NGO: screenings and therapist

    /** All M-CHAT-R tests of this child. */
    public function screeningTests(): HasMany
    {
        return $this->hasMany(ScreeningTest::class, 'childID', 'childID');
    }

    /** All screening results of this child. */
    public function screeningResults(): HasMany
    {
        return $this->hasMany(ScreeningResult::class, 'childID', 'childID');
    }

    /** The open therapist assignment, if any. */
    public function currentAssignment(): HasOne
    {
        return $this->hasOne(TherapistAssignment::class, 'childID', 'childID')->whereNull('endedAt')->latestOfMany('assignmentID');
    }

    public function nextOfKin(): HasOne
    {
        return $this->hasOne(ChildNextOfKin::class, 'childID', 'childID');
    }

    /** Sets the BPPOKU Bahagian A fields (personal, education, employment) from validated data. */
    public function setBppokuDetails(array $details): void
    {
        if ($details === []) {
            return;   // nothing sent: keep the stored BPPOKU details
        }

        foreach (self::BPPOKU_FIELDS as $field) {
            if (! array_key_exists($field, $details)) {
                continue;
            }
            $value = $details[$field];
            $this->{$field} = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
        }

        $this->seekingEmployment = (bool) ($details['seekingEmployment'] ?? false);

        if ($this->educationLevel !== 'Other') {
            $this->educationLevelOther = null;
        }
        if ($this->employmentSector === 'Not applicable') {
            foreach (self::BPPOKU_EMPLOYER_FIELDS as $field) {
                $this->{$field} = null;
            }
        }
    }

    /** Cname: the child's name (CFName + CLName). */
    public function getCnameAttribute(): string
    {
        return trim($this->CFName . ' ' . $this->CLName);
    }

    /** Sets all BPPOKU fields of a new profile. parentID is set by the controller; address is the parent's. */
    public function createProfile(array $details): void
    {
        $this->CFName = trim($details['CFName']);
        $this->CLName = trim($details['CLName']);
        $this->childIC = $details['childIC'];
        $this->DOB = $details['DOB'];
        $this->gender = $details['gender'];
        $this->address = trim($details['address']);
        $this->relationship = $details['relationship'];
    }

    /**
     * Updates the editable fields. IC, date of birth and gender identify the
     * child and are locked after the profile is created. The address always
     * follows the parent's profile, so it is not edited here.
     */
    public function updateDetails(string $cfName, string $clName, string $relationship): bool
    {
        if (trim($cfName) === '' || trim($clName) === '' || trim($relationship) === '') {
            return false;
        }

        $this->CFName = trim($cfName);
        $this->CLName = trim($clName);
        $this->relationship = $relationship;

        return true;
    }

    /** True if this profile was registered by the given parent. */
    public function isOwnedBy($parentID): bool
    {
        return (int) $this->parentID === (int) $parentID;
    }

    // ------------------------------------------------ M-CHAT-R screening eligibility

    /** True if the child is 18 to 24 months old today (config/aesss.php). */
    public function isEligibleForScreening(?\DateTimeInterface $onDate = null): bool
    {
        $age = $this->getAgeInMonths($onDate);

        return $age >= (int) config('aesss.mchat_min_months') && $age <= (int) config('aesss.mchat_max_months');
    }

    /** "eligible", "too_young" or "too_old". */
    public function screeningStatus(?\DateTimeInterface $onDate = null): string
    {
        $age = $this->getAgeInMonths($onDate);

        return match (true) {
            $age < (int) config('aesss.mchat_min_months') => 'too_young',
            $age > (int) config('aesss.mchat_max_months') => 'too_old',
            default => 'eligible',
        };
    }

    /** First day the child can be screened (the day they turn 18 months). */
    public function screeningStartDate(): \Illuminate\Support\Carbon
    {
        return $this->DOB->copy()->addMonthsNoOverflow((int) config('aesss.mchat_min_months'));
    }

    /** Last day the child can be screened (the day before they turn 25 months). */
    public function screeningEndDate(): \Illuminate\Support\Carbon
    {
        return $this->DOB->copy()->addMonthsNoOverflow((int) config('aesss.mchat_max_months') + 1)->subDay();
    }

    /** Short reason shown next to the child, e.g. "Not eligible yet – can be screened from 11 Oct 2026". */
    public function screeningEligibilityText(): string
    {
        return match ($this->screeningStatus()) {
            'eligible' => 'Eligible for screening until ' . $this->screeningEndDate()->format('d M Y'),
            'too_young' => 'Not eligible yet – can be screened from ' . $this->screeningStartDate()->format('d M Y'),
            default => sprintf('Not eligible – screening is only for children aged %d to %d months',
                config('aesss.mchat_min_months'), config('aesss.mchat_max_months')),
        };
    }

    /** Age in completed months, used by the Screening subsystem (18–24 month check in US003). */
    public function getAgeInMonths(?\DateTimeInterface $onDate = null): int
    {
        $onDate = $onDate ?? now();
        $dob = $this->DOB;

        $months = ((int) $onDate->format('Y') - (int) $dob->format('Y')) * 12
            + ((int) $onDate->format('n') - (int) $dob->format('n'));

        if ((int) $onDate->format('j') < (int) $dob->format('j')) {
            $months--;
        }

        return max(0, $months);
    }
}