<?php

namespace Database\Seeders;

use App\Models\Therapist;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A few therapists working with the NGO, so children can be assigned straight away.
 * Therapists have no AESSS account; NGO staff manage them under Therapists.
 * Safe to run more than once: a therapist with the same email is not added again.
 */
class TherapistSeeder extends Seeder
{
    public const THERAPISTS = [
        ['Dr. Lim Mei Ling', 'Speech and language therapy', 'meiling.lim@pusatterapi.my', '07-5531234', 'Pusat Terapi Kanak-Kanak Skudai', 8],
        ['Puan Siti Hajar binti Osman', 'Occupational therapy', 'sitihajar@pusatterapi.my', '012-7654321', 'Klinik Pemulihan Kanak-Kanak Johor Bahru', 10],
        ['Encik Muhammad Faiz bin Rahim', 'Behavioural therapy (ABA)', 'faiz.rahim@autismcare.my', '013-2468101', 'Autism Care Centre Iskandar Puteri', 6],
        ['Dr. Kavitha a/p Raman', 'Clinical psychology', 'kavitha.raman@mindwell.my', '016-3579135', 'MindWell Child Psychology Clinic, Kulai', 8],
        ['Dr. Tan Wei Jie', 'Developmental paediatrics', 'weijie.tan@hsajb.gov.my', '07-2257000', 'Hospital Sultanah Aminah, Johor Bahru', 12],
        ['Cik Nurul Ain binti Zakaria', 'Special education', 'nurulain@pdkskudai.my', '019-8765432', 'PDK (Pemulihan Dalam Komuniti) Skudai', 10],
    ];

    public function run(): void
    {
        $createdBy = User::where('role', User::ROLE_NGO_STAFF)->value('userID');

        foreach (self::THERAPISTS as [$name, $specialisation, $email, $phone, $centre, $max]) {
            Therapist::firstOrCreate(['email' => $email], [
                'fullName' => $name,
                'specialisation' => $specialisation,
                'phoneNo' => $phone,
                'centre' => $centre,
                'maxCaseload' => $max,
                'isActive' => true,
                'createdBy' => $createdBy,
                'createdAt' => now(),
            ]);
        }
    }
}
