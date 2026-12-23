<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parent notifications get an urgency (URGENT / IMPORTANT / INFO).
 * `staff_notifications` is the NGO notification inbox: one row per NGO staff member,
 * e.g. an alert when a new medium- or high-risk result is recorded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications', 'urgency')) {
                $table->string('urgency', 10)->nullable();
            }
        });

        Schema::create('staff_notifications', function (Blueprint $table) {
            $table->increments('staffNotificationID');
            $table->unsignedInteger('userID');                     // the NGO staff member
            $table->string('type', 20);                            // RISK_ALERT, ...
            $table->string('urgency', 10)->default('INFO');
            $table->string('title', 150);
            $table->string('message', 500);
            $table->unsignedInteger('childID')->nullable();
            $table->unsignedInteger('screeningResultID')->nullable();
            $table->boolean('isRead')->default(false);
            $table->dateTime('createdDate');

            $table->foreign('userID')->references('userID')->on('users')->cascadeOnDelete();
            $table->foreign('childID')->references('childID')->on('children')->nullOnDelete();
            $table->index(['userID', 'isRead']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_notifications');
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn('urgency');
        });
    }
};
