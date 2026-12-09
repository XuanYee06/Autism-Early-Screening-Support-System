<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P004 Metrics Signals: `notifications` (Section 5.2.8).
 * createdDate is a DATETIME (not VARCHAR(10)) so the time can be shown and sorted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->increments('notificationID');
            $table->unsignedInteger('parentID');
            $table->unsignedInteger('screeningResultID')->nullable();
            $table->string('message', 255);
            $table->dateTime('createdDate');
            $table->boolean('isRead')->default(false);

            $table->foreign('parentID')->references('userID')->on('users');
            $table->foreign('screeningResultID')->references('screeningResultID')->on('screening_results');
            $table->index(['parentID', 'isRead']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
