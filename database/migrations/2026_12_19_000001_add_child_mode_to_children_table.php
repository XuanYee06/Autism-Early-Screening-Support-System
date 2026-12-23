<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P003 Child Mode: the child opens the picture board from the device's Home screen
 * without the parent logging in each time.
 *  - kidToken : secret part of the child's board link (null = Child Mode is off)
 *  - kidPin   : hashed 4-digit parent PIN that leaves Child Mode
 *  - kidLang  : language of the spoken words (en, ms or zh)
 *  - kidAlertAt : last time an urgent-card alert was sent to the parent (limits repeats)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->string('kidToken', 64)->nullable()->unique();
            $table->string('kidPin', 100)->nullable();
            $table->string('kidLang', 5)->nullable();
            $table->dateTime('kidAlertAt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropUnique(['kidToken']);
            $table->dropColumn(['kidToken', 'kidPin', 'kidLang', 'kidAlertAt']);
        });
    }
};
