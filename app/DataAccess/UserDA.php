<?php

namespace App\DataAccess;

use App\Models\User;

/**
 * Data Access Layer – UserDA (P001 User Management)
 * Reads and writes the `users` table. Controllers never query the table directly.
 */
class UserDA
{
    /** INSERT a new user and return the generated userID. */
    public function insertUser(User $user): int
    {
        $user->save();

        return (int) $user->userID;
    }

    /** SELECT the user with this email (emails are stored in lower case). */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', strtolower(trim($email)))->first();
    }

    public function findById(int $userID): ?User
    {
        return User::find($userID);
    }

    /** Hash and UPDATE the user's password (used by Reset Password). */
    public function updatePassword(User $user, string $newPassword): bool
    {
        $user->setPassword($newPassword);

        return $user->save();
    }
    
    /** UPDATE the user's profile columns. */
    public function updateUser(User $user): bool
    {
        return $user->save();
    }
}
