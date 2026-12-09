<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P004: lets a parent delete a notification. The row is hidden (deletedAt is set), not removed,
 * so the follow-up scheduler still knows when the last reminder was sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dateTime('deletedAt')->nullable()->after('isRead');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn('deletedAt');
        });
    }
};
