<?php

namespace Database\Seeders;

use App\Models\PictureCard;
use Illuminate\Database\Seeder;

/**
 * P003 default picture cards (Figures 6.2.3.2–6.2.3.3). They have no parentID and
 * isCustom = false, so every parent sees them. Images are in public/images/aac.
 */
class PictureCardSeeder extends Seeder
{
    public function run(): void
    {
        $cards = [
            // [category, card name, what the card says, image file]
            ['Basic Needs', 'Eat', 'I want to eat', 'eat'],
            ['Basic Needs', 'Drink', 'I want to drink', 'drink'],
            ['Basic Needs', 'Toilet', 'I need the toilet', 'toilet'],
            ['Basic Needs', 'Sleep', 'I am sleepy', 'sleep'],
            ['Basic Needs', 'Help', 'Help me, please', 'help'],
            ['Feelings', 'Happy', 'I am happy', 'happy'],
            ['Feelings', 'Sad', 'I am sad', 'sad'],
            ['Feelings', 'Angry', 'I am angry', 'angry'],
            ['Feelings', 'Tired', 'I am tired', 'tired'],
            ['Feelings', 'Scared', 'I am scared', 'scared'],
            ['Actions', 'Play', 'I want to play', 'play'],
            ['Actions', 'Stop', 'Stop, please', 'stop'],
            ['Actions', 'More', 'More, please', 'more'],
            ['Actions', 'Go', 'Let\'s go', 'go'],
            ['Actions', 'Look', 'Look at this', 'look'],
            ['People', 'Mom', 'I want Mom', 'mom'],
            ['People', 'Dad', 'I want Dad', 'dad'],
            ['People', 'Teacher', 'I want my teacher', 'teacher'],
            ['People', 'Friend', 'I want my friend', 'friend'],
        ];

        foreach ($cards as [$category, $name, $speech, $image]) {
            PictureCard::firstOrCreate(
                ['cardName' => $name, 'categoryName' => $category, 'isCustom' => false],
                [
                    'parentID' => null,
                    'imageURL' => '/images/aac/' . $image . '.svg',
                    'audioPrompt' => 'web-speech',
                    'speechText' => $speech,
                ]
            );
        }
    }
}
