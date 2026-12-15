<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P002 / P004: M-CHAT-R questions that NGO staff can edit.
 *
 * `mchat_questions` holds the questionnaire shown to parents. It is filled here
 * with the 20 official items from config/mchat.php, so the questionnaire works
 * straight after `php artisan migrate`, with or without seeding.
 *
 * `mchat_settings` is a single row with the risk cut-offs
 * (official M-CHAT-R: 0–2 Low, 3–7 Medium, 8–20 High).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mchat_questions', function (Blueprint $table) {
            $table->increments('questionID');
            $table->unsignedSmallInteger('sortOrder');
            $table->unsignedTinyInteger('officialItem')->nullable();   // 1–20 for the official items, NULL if added by the NGO
            $table->string('questionText', 500);                        // English
            $table->string('questionText_ms', 500)->nullable();         // Bahasa Melayu (optional)
            $table->string('questionText_zh', 500)->nullable();         // Chinese (optional)
            $table->enum('atRiskAnswer', ['Yes', 'No'])->default('No'); // the answer that scores 1 point
            $table->boolean('isActive')->default(true);
            $table->unsignedInteger('updatedBy')->nullable();
            $table->dateTime('updatedAt')->nullable();

            $table->foreign('updatedBy')->references('userID')->on('users')->nullOnDelete();
            $table->index(['isActive', 'sortOrder']);
        });

        Schema::create('mchat_settings', function (Blueprint $table) {
            $table->increments('settingID');
            $table->unsignedTinyInteger('lowMax')->default(2);      // score 0..lowMax is Low risk
            $table->unsignedTinyInteger('mediumMax')->default(7);   // lowMax+1..mediumMax is Medium; above is High
            $table->unsignedInteger('updatedBy')->nullable();
            $table->dateTime('updatedAt')->nullable();

            $table->foreign('updatedBy')->references('userID')->on('users')->nullOnDelete();
        });

        $reverse = (array) config('mchat.reverse_items', [2, 5, 12]);
        $rows = [];
        foreach ((array) config('mchat.questions', []) as $n => $text) {
            $rows[] = [
                'sortOrder' => $n,
                'officialItem' => $n,
                'questionText' => $text,
                'atRiskAnswer' => in_array($n, $reverse, true) ? 'Yes' : 'No',
                'isActive' => true,
            ];
        }
        if ($rows !== []) {
            DB::table('mchat_questions')->insert($rows);
        }

        DB::table('mchat_settings')->insert([
            'lowMax' => (int) config('mchat.low_max', 2),
            'mediumMax' => (int) config('mchat.medium_max', 7),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('mchat_settings');
        Schema::dropIfExists('mchat_questions');
    }
};
