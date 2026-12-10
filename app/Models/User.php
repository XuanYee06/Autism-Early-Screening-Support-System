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
    public const ROLE_NGO_STAFF = 'NGO_STAFF';

    protected $table = 'users';
    protected $primaryKey = 'userID';
    public $timestamps = false;

    protected $fillable = [
        'fullName',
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

    /** Returns the account details for display (password excluded). */
    public function getUserDetails(): array
    {
        return [
            'userID' => $this->userID,
            'fullName' => $this->fullName,
            'email' => $this->email,
            'phoneNo' => $this->phoneNo,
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

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /** Assigns new account details. Returns false if any value is empty. */
    public function updateDetails(string $fullName, string $email, string $phoneNo): bool
    {
        if (trim($fullName) === '' || trim($email) === '' || trim($phoneNo) === '') {
            return false;
        }

        $this->fullName = trim($fullName);
        $this->email = strtolower(trim($email));
        $this->phoneNo = trim($phoneNo);

        return true;
    }
}
