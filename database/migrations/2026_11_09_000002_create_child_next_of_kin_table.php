<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BPPOKU Bahagian A – Maklumat Waris Terdekat (items 1–19). One row per child. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_next_of_kin', function (Blueprint $table) {
            $table->increments('nextOfKinID');
            $table->unsignedInteger('childID')->unique();
            $table->string('icNo', 14)->nullable();                   // 1. No. MyKad
            $table->string('passportNo', 20)->nullable();             // 2. No. Pasport
            $table->string('fullName', 100);                          // 3. Nama Penuh
            $table->string('nationality', 20)->default('Malaysia');   // 4. Warganegara
            $table->string('nationalityOther', 60)->nullable();
            $table->string('relationship', 20);                       // 5. Hubungan
            $table->string('relationshipOther', 60)->nullable();
            $table->string('occupation', 100)->nullable();            // 6. Pekerjaan
            $table->string('monthlyIncome', 30)->nullable();          // 7. Pendapatan Sebulan
            $table->string('permanentAddress', 255);                  // 8. Alamat Tetap
            $table->char('permanentPostcode', 5);                     // 9. Poskod
            $table->string('permanentCity', 60);                      // 10. Bandar
            $table->string('permanentState', 30);                     // 11. Negeri
            $table->string('homePhone', 15)->nullable();              // 12. No. Tel. Rumah
            $table->string('officePhone', 15)->nullable();            // 13. No. Tel. Pejabat
            $table->string('mobilePhone', 15);                        // 14. No. Tel. Bimbit
            $table->string('email', 150)->nullable();                 // 15. Alamat E-mel
            $table->string('mailingAddress', 255);                    // 16. Alamat Surat-Menyurat
            $table->char('mailingPostcode', 5);                       // 17. Poskod
            $table->string('mailingCity', 60);                        // 18. Bandar
            $table->string('mailingState', 30);                       // 19. Negeri

            $table->foreign('childID')->references('childID')->on('children')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_next_of_kin');
    }
};
