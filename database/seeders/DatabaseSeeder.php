<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * NGO staff cannot sign up themselves (US001 main flow is for parents only),
 * so the first NGO staff account is created here. It also loads the default
 * AAC picture cards (P003) and adds a few NGO therapists.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PictureCardSeeder::class);    // P003 default AAC cards

        $email = env('SEED_NGO_EMAIL', 'ngo.staff@aesss.test');

        if (! User::where('email', $email)->exists()) {
            $staff = new User([
                'SFName' => 'Adam',
                'SLName' => 'Iskandar',
                'staffNo' => 'S001',
                'email' => $email,
                'phoneNo' => '012-3456789',
                'role' => User::ROLE_NGO_STAFF,
                'accRegistrationDetails' => now(),
            ]);
            $staff->setPassword(env('SEED_NGO_PASSWORD', 'ChangeMe123'));
            $staff->save();
        }

        $this->call(TherapistSeeder::class);     // a few NGO therapists
    }
}
