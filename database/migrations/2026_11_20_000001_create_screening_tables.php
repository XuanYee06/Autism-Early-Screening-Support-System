<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** P002 Screening: `screening_tests` (Section 5.2.3) and `screening_results` (Section 5.2.4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_tests', function (Blueprint $table) {
            $table->increments('testID');
            $table->unsignedInteger('parentID');
            $table->unsignedInteger('childID');
            $table->unsignedTinyInteger('childAgeInMonths');
            $table->enum('childGender', ['Male', 'Female']);
            $table->dateTime('dateTaken');
            $table->json('questionAnswers');                 // 20 answers, "Yes"/"No", in question order
            $table->unsignedTinyInteger('totalScore');        // 0 to 20
            $table->enum('riskLevel', ['LOW', 'MEDIUM', 'HIGH']);

            $table->foreign('parentID')->references('userID')->on('users');
            $table->foreign('childID')->references('childID')->on('children');
            $table->index(['childID', 'dateTaken']);
        });

        Schema::create('screening_results', function (Blueprint $table) {
            $table->increments('screeningResultID');
            $table->unsignedInteger('testID')->unique();      // one result per test
            $table->unsignedInteger('childID');
            $table->unsignedInteger('parentID');
            $table->enum('riskLevel', ['LOW', 'MEDIUM', 'HIGH']);
            $table->string('communicationSummary', 255);
            $table->dateTime('reportDate');
            $table->unsignedTinyInteger('followUpCount')->default(0);

            $table->foreign('testID')->references('testID')->on('screening_tests');
            $table->foreign('childID')->references('childID')->on('children');
            $table->foreign('parentID')->references('userID')->on('users');
            $table->index('riskLevel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_results');
        Schema::dropIfExists('screening_tests');
    }
};
