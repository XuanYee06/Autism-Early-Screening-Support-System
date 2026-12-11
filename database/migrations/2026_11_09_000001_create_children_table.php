<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** `children` follows the Child entity in Section 5.2.2. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->increments('childID');
            $table->unsignedInteger('parentID');
            $table->string('CFName', 50);                     // child first name (Cname = CFName + CLName)
            $table->string('CLName', 50);                     // child last name
            $table->string('childIC', 14)->unique();          // stored as YYMMDD-PB-###G
            $table->date('DOB');
            $table->enum('gender', ['Male', 'Female']);
            $table->string('address', 255);                   // copied from the parent's profile
            $table->string('relationship', 30);

            $table->foreign('parentID')->references('userID')->on('users')->cascadeOnDelete();
            $table->index('parentID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
