<?php

namespace Database\Seeders;

use App\DataAccess\PictureCardDA;
use Illuminate\Database\Seeder;

/**
 * P003 default picture cards (Figures 6.2.3.2–6.2.3.3). They have no parentID and
 * isCustom = false, so every parent sees them. The list is in config/aac_cards.php
 * and the images are in public/images/aac. Safe to run again: only missing cards
 * are added.
 */
class PictureCardSeeder extends Seeder
{
    public function run(PictureCardDA $cardDA): void
    {
        $added = $cardDA->ensureDefaultCards();
        $this->command?->info("Default picture cards added: {$added}");
    }
}
