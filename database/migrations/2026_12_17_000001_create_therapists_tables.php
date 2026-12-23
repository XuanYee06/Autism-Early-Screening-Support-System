<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NGO therapists and the children each one tracks.
 * - `therapists`: managed by NGO staff (therapists do not log in).
 * - `child_therapist_assignments`: one open assignment per child
 *   (endedAt = NULL); older rows keep the history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('therapists', function (Blueprint $table) {
            $table->increments('therapistID');
            $table->string('fullName', 100);
            $table->string('specialisation', 60);
            $table->string('email', 150)->nullable()->unique();
            $table->string('phoneNo', 15)->nullable();
            $table->string('centre', 150)->nullable();               // clinic / centre / location
            $table->unsignedSmallInteger('maxCaseload')->default(10);
            $table->boolean('isActive')->default(true);
            $table->unsignedInteger('createdBy')->nullable();        // NGO staff userID
            $table->dateTime('createdAt');

            $table->foreign('createdBy')->references('userID')->on('users')->nullOnDelete();
        });

        Schema::create('child_therapist_assignments', function (Blueprint $table) {
            $table->increments('assignmentID');
            $table->unsignedInteger('childID');
            $table->unsignedInteger('therapistID');
            $table->unsignedInteger('assignedBy')->nullable();       // NGO staff userID
            $table->dateTime('assignedAt');
            $table->dateTime('endedAt')->nullable();
            $table->string('notes', 255)->nullable();

            $table->foreign('childID')->references('childID')->on('children')->cascadeOnDelete();
            $table->foreign('therapistID')->references('therapistID')->on('therapists');
            $table->foreign('assignedBy')->references('userID')->on('users')->nullOnDelete();
            $table->index(['childID', 'endedAt']);
            $table->index(['therapistID', 'endedAt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_therapist_assignments');
        Schema::dropIfExists('therapists');
    }
};
