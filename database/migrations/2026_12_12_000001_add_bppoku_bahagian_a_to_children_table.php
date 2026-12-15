<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the rest of JKM BPPOKU (Pindaan 2019) Bahagian A to `children`, for the
 * child as the applicant (Pemohon). The existing columns (CFName, CLName,
 * childIC, DOB, gender, address, relationship) are not changed.
 * Maklumat Waris Terdekat is in `child_next_of_kin`.
 * Each column is added only when missing, so this also runs on an existing database.
 */
return new class extends Migration
{
    private function columns(): array
    {
        return [
            // ---- Maklumat Peribadi (items 2, 4–9, 13; 1, 3, 10–12 are already stored)
            'militaryIcNo' => fn (Blueprint $t) => $t->string('militaryIcNo', 12)->nullable(),          // 2. No. KP Tentera
            'maritalStatus' => fn (Blueprint $t) => $t->string('maritalStatus', 20)->default('Not married'), // 4. Status Perkahwinan
            'numberOfChildren' => fn (Blueprint $t) => $t->unsignedTinyInteger('numberOfChildren')->default(0), // 5. Bilangan Anak
            'homePhone' => fn (Blueprint $t) => $t->string('homePhone', 15)->nullable(),                  // 6. No. Telefon Rumah
            'officePhone' => fn (Blueprint $t) => $t->string('officePhone', 15)->nullable(),              // 7. No. Telefon Pejabat
            'mobilePhone' => fn (Blueprint $t) => $t->string('mobilePhone', 15)->nullable(),              // 8. No. Telefon Bimbit
            'email' => fn (Blueprint $t) => $t->string('email', 150)->nullable(),                         // 9. Alamat E-mel
            'state' => fn (Blueprint $t) => $t->string('state', 30)->nullable(),                          // 13. Negeri

            // ---- Maklumat Pendidikan (items 1–3)
            'educationLevel' => fn (Blueprint $t) => $t->string('educationLevel', 30)->default('No schooling'),
            'educationLevelOther' => fn (Blueprint $t) => $t->string('educationLevelOther', 100)->nullable(),
            'fieldOfStudy' => fn (Blueprint $t) => $t->string('fieldOfStudy', 100)->nullable(),
            'institutionName' => fn (Blueprint $t) => $t->string('institutionName', 150)->nullable(),

            // ---- Maklumat Pekerjaan (items 1–12)
            'employmentSector' => fn (Blueprint $t) => $t->string('employmentSector', 30)->default('Not applicable'),
            'employmentStatus' => fn (Blueprint $t) => $t->string('employmentStatus', 30)->default('Not working'),
            'occupation' => fn (Blueprint $t) => $t->string('occupation', 100)->nullable(),
            'employerName' => fn (Blueprint $t) => $t->string('employerName', 150)->nullable(),
            'employerPhone' => fn (Blueprint $t) => $t->string('employerPhone', 15)->nullable(),
            'employerAddress' => fn (Blueprint $t) => $t->string('employerAddress', 255)->nullable(),
            'employerCity' => fn (Blueprint $t) => $t->string('employerCity', 60)->nullable(),
            'employerPostcode' => fn (Blueprint $t) => $t->char('employerPostcode', 5)->nullable(),
            'employerState' => fn (Blueprint $t) => $t->string('employerState', 30)->nullable(),
            'incomeRange' => fn (Blueprint $t) => $t->string('incomeRange', 30)->nullable(),
            'otherIncomeSource' => fn (Blueprint $t) => $t->string('otherIncomeSource', 150)->nullable(),   // e.g. PERKESO, pension
            'seekingEmployment' => fn (Blueprint $t) => $t->boolean('seekingEmployment')->default(false),
        ];
    }

    public function up(): void
    {
        $missing = array_filter(
            $this->columns(),
            fn (string $column) => ! Schema::hasColumn('children', $column),
            ARRAY_FILTER_USE_KEY
        );

        if ($missing === []) {
            return;
        }

        Schema::table('children', function (Blueprint $table) use ($missing) {
            foreach ($missing as $add) {
                $add($table);
            }
        });
    }

    public function down(): void
    {
        $present = array_values(array_filter(
            array_keys($this->columns()),
            fn (string $column) => Schema::hasColumn('children', $column)
        ));

        if ($present !== []) {
            Schema::table('children', fn (Blueprint $table) => $table->dropColumn($present));
        }
    }
};
