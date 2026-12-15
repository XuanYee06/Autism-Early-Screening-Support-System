<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

/**
 * Domain Layer – <<entity>> User (P001 User Management)
 *
 * A registered account, either a Parent or an NGO Staff member (UC01).
 * Extends Laravel's Authenticatable only so the built-in password broker
 * can send reset links (US001 A2). Login itself uses AuthController + JWT.
 */
class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_PARENT = 'PARENT';
    public const ROLE_NGO_STAFF = 'NGO_Staff';

    protected $table = 'users';
    protected $primaryKey = 'userID';
    public $timestamps = false;

    protected $fillable = [
        'PFName',      // parent first name
        'PLName',      // parent last name
        'SFName',      // NGO staff first name
        'SLName',      // NGO staff last name
        'staffNo',     // NGO staff number, e.g. S001
        'email',
        'phoneNo',
        'street',
        'city',
        'postcode',
        'role',
        'accRegistrationDetails',
    ];

    /** Never send the hash to a view or JSON response. */
    protected $hidden = ['password'];

    protected $casts = [
        'accRegistrationDetails' => 'datetime',
    ];

    /** User 1 — 0..* Child (registers) */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'parentID', 'userID');
    }

    /** Pname: the parent's name (PFName + PLName). */
    public function getPnameAttribute(): string
    {
        return trim($this->PFName . ' ' . $this->PLName);
    }

    /** Sname: the NGO staff member's name (SFName + SLName). */
    public function getSnameAttribute(): string
    {
        return trim($this->SFName . ' ' . $this->SLName);
    }

    /** The name to show for this account, whichever role it has. */
    public function getDisplayNameAttribute(): string
    {
        return $this->hasRole(self::ROLE_NGO_STAFF) ? $this->Sname : $this->Pname;
    }

    /** "Street, Postcode City", or null until the parent has entered the whole address. */
    public function getFullAddress(): ?string
    {
        if (blank($this->street) || blank($this->city) || blank($this->postcode)) {
            return null;
        }

        return $this->street . ', ' . $this->postcode . ' ' . $this->city;
    }

    /** Returns the account details for display (password excluded). */
    public function getUserDetails(): array
    {
        return [
            'userID' => $this->userID,
            'PFName' => $this->PFName,
            'PLName' => $this->PLName,
            'SFName' => $this->SFName,
            'SLName' => $this->SLName,
            'staffNo' => $this->staffNo,
            'email' => $this->email,
            'phoneNo' => $this->phoneNo,
            'street' => $this->street,
            'city' => $this->city,
            'postcode' => $this->postcode,
            'role' => $this->role,
            'accRegistrationDetails' => $this->accRegistrationDetails,
        ];
    }

    /** Stores a bcrypt hash of the plain password, never the plain text. */
    public function setPassword(string $plainPassword): void
    {
        $this->password = Hash::make($plainPassword);
    }

    /** Compares the entered password with the stored bcrypt hash. */
    public function authenticate(string $password): bool
    {
        // Accounts created with Google have no local password. Returning false here
        // (SDD Table 4.1 step 4 says true) stops anyone from logging into such an
        // account through the email/password form with any password.
        if (empty($this->password)) {
            return false;
        }

        return Hash::check($password, $this->password);
    }

    /**
     * Role check, ignoring case. The database stores 'NGO_Staff' (Section 5.2.1),
     * while the routes (jwt:NGO_STAFF), the login form and the layout use 'NGO_STAFF'.
     * A strict === made every NGO staff page return 403 and the NGO login fail.
     */
    public function hasRole(string $role): bool
    {
        return strcasecmp((string) $this->role, $role) === 0;
    }

    /** Assigns a parent's new account details. Returns false if any value is empty. */
    public function updateDetails(string $firstName, string $lastName, string $email, string $phoneNo): bool
    {
        if (trim($firstName) === '' || trim($lastName) === '' || trim($email) === '' || trim($phoneNo) === '') {
            return false;
        }

        $this->PFName = trim($firstName);
        $this->PLName = trim($lastName);
        $this->email = strtolower(trim($email));
        $this->phoneNo = trim($phoneNo);

        return true;
    }
}