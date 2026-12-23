<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email verification after registration, and the parent's notification preferences.
 * Existing accounts keep working; they are asked to verify their email on the dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'emailVerifiedAt')) {
                $table->dateTime('emailVerifiedAt')->nullable();
            }
            if (! Schema::hasColumn('users', 'notificationPrefs')) {
                $table->text('notificationPrefs')->nullable();      // JSON, see User::notificationPreferences()
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['emailVerifiedAt', 'notificationPrefs']);
        });
    }
};
