<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domain Layer – <<entity>> ChildNextOfKin (P001 User Management, UC02)
 *
 * BPPOKU (Pindaan 2019) Bahagian A – Maklumat Waris Terdekat for one child.
 * Usually the registering parent; pre-filled from the parent's account.
 */
class ChildNextOfKin extends Model
{
    public const FIELDS = [
        'icNo', 'passportNo', 'fullName', 'nationality', 'nationalityOther',
        'relationship', 'relationshipOther', 'occupation', 'monthlyIncome',
        'permanentAddress', 'permanentPostcode', 'permanentCity', 'permanentState',
        'homePhone', 'officePhone', 'mobilePhone', 'email',
        'mailingAddress', 'mailingPostcode', 'mailingCity', 'mailingState',
    ];

    protected $table = 'child_next_of_kin';
    protected $primaryKey = 'nextOfKinID';
    public $timestamps = false;

    protected $fillable = self::FIELDS;

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    /** Sets all fields from the validated form data. */
    public function setDetails(array $details): void
    {
        foreach (self::FIELDS as $field) {
            $value = $details[$field] ?? null;
            $this->{$field} = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
        }

        if ($this->nationality !== 'Other') {
            $this->nationalityOther = null;
        }
        if ($this->relationship !== 'Other') {
            $this->relationshipOther = null;
        }
    }

    /** e.g. "Mother" or the text typed for "Other". */
    public function relationshipText(): string
    {
        return $this->relationship === 'Other' && $this->relationshipOther
            ? $this->relationshipOther
            : (string) $this->relationship;
    }

    public function nationalityText(): string
    {
        return $this->nationality === 'Other' && $this->nationalityOther
            ? $this->nationalityOther
            : (string) $this->nationality;
    }
}
