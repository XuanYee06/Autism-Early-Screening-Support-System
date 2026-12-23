<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AAC board personalisation:
 *  - picture_cards.childID: a custom card can belong to one child's board only (NULL = all of the parent's children)
 *  - picture_cards.deletedAt: removing a custom card hides it but keeps the communication history
 *  - child_card_settings: favourite / hidden cards per child
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('picture_cards', function (Blueprint $table) {
            if (! Schema::hasColumn('picture_cards', 'childID')) {
                $table->unsignedInteger('childID')->nullable()->index();   // no FK: works on SQLite and MySQL alike
            }
            if (! Schema::hasColumn('picture_cards', 'deletedAt')) {
                $table->dateTime('deletedAt')->nullable();
            }
        });

        Schema::create('child_card_settings', function (Blueprint $table) {
            $table->increments('settingID');
            $table->unsignedInteger('childID');
            $table->unsignedInteger('cardID');
            $table->boolean('isFavourite')->default(false);
            $table->boolean('isHidden')->default(false);

            $table->unique(['childID', 'cardID']);
            $table->foreign('childID')->references('childID')->on('children')->cascadeOnDelete();
            $table->foreign('cardID')->references('cardID')->on('picture_cards')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_card_settings');
        Schema::table('picture_cards', function (Blueprint $table) {
            $table->dropColumn(['childID', 'deletedAt']);
        });
    }
};
