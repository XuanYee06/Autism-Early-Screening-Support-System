<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets NGO follow-up notifications point to a child and the therapist the child
 * was assigned to. All columns are nullable, so existing notifications are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications', 'type')) {
                $table->string('type', 20)->nullable();             // FOLLOW_UP for NGO follow-ups
            }
            if (! Schema::hasColumn('notifications', 'childID')) {
                $table->unsignedInteger('childID')->nullable();
            }
            if (! Schema::hasColumn('notifications', 'therapistID')) {
                $table->unsignedInteger('therapistID')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            foreach (['type', 'childID', 'therapistID'] as $column) {
                if (Schema::hasColumn('notifications', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
