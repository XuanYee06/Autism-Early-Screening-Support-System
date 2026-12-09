<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P003 Communication: `communication_boards` (5.2.5), `picture_cards` (5.2.6)
 * and `communication_logs` (5.2.7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communication_boards', function (Blueprint $table) {
            $table->increments('boardID');
            $table->string('boardName', 100);
            $table->unsignedInteger('childID')->unique();      // one board per child
            $table->unsignedInteger('parentID');

            $table->foreign('childID')->references('childID')->on('children')->cascadeOnDelete();
            $table->foreign('parentID')->references('userID')->on('users');
        });

        Schema::create('picture_cards', function (Blueprint $table) {
            $table->increments('cardID');
            $table->unsignedInteger('parentID')->nullable();   // NULL for the default cards
            $table->string('cardName', 100);
            $table->string('categoryName', 50);
            $table->string('imageURL', 255);
            $table->string('audioPrompt', 255)->nullable();
            $table->string('speechText', 255);
            $table->boolean('isCustom')->default(false);

            $table->foreign('parentID')->references('userID')->on('users');
            $table->index(['categoryName', 'isCustom']);
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->increments('logID');
            $table->unsignedInteger('childID');
            $table->unsignedInteger('parentID');
            $table->unsignedInteger('cardID');
            $table->string('cardName', 100);                    // kept even if the card is removed later
            $table->string('categoryName', 50);
            $table->dateTime('clickTimestamp');
            $table->date('dateLogged');

            $table->foreign('childID')->references('childID')->on('children');
            $table->foreign('parentID')->references('userID')->on('users');
            $table->foreign('cardID')->references('cardID')->on('picture_cards');
            $table->index(['childID', 'dateLogged']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('picture_cards');
        Schema::dropIfExists('communication_boards');
    }
};
