<?php

/*
| P003 default AAC picture cards (Figures 6.2.3.2–6.2.3.3).
|
| One list used by both PictureCardSeeder and PictureCardDA::ensureDefaultCards(),
| so the board refills itself if the picture_cards table is ever empty (for
| example after `migrate:fresh` without `--seed`).
|
| Each row: [category, card name, what the card says, image file in public/images/aac].
| Card names and speech text are translated in lang/ms.json and lang/zh.json.
| Categories must also be listed in config('aesss.card_categories').
*/
return [
    // ---------------------------------------------------------- Basic Needs
    ['Basic Needs', 'Eat', 'I want to eat', 'eat'],
    ['Basic Needs', 'Drink', 'I want to drink', 'drink'],
    ['Basic Needs', 'Toilet', 'I need the toilet', 'toilet'],
    ['Basic Needs', 'Sleep', 'I am sleepy', 'sleep'],
    ['Basic Needs', 'Help', 'Help me, please', 'help'],
    ['Basic Needs', 'Hurt', 'It hurts', 'hurt'],
    ['Basic Needs', 'Break', 'I need a break', 'break'],
    ['Basic Needs', 'Wash hands', 'I want to wash my hands', 'wash-hands'],
    ['Basic Needs', 'Bath', 'I want to take a bath', 'bath'],
    ['Basic Needs', 'Hot', 'I feel hot', 'hot'],
    ['Basic Needs', 'Cold', 'I feel cold', 'cold'],

    // ------------------------------------------------------------- Feelings
    ['Feelings', 'Happy', 'I am happy', 'happy'],
    ['Feelings', 'Sad', 'I am sad', 'sad'],
    ['Feelings', 'Angry', 'I am angry', 'angry'],
    ['Feelings', 'Tired', 'I am tired', 'tired'],
    ['Feelings', 'Scared', 'I am scared', 'scared'],
    ['Feelings', 'Excited', 'I am excited', 'excited'],
    ['Feelings', 'Calm', 'I feel calm', 'calm'],
    ['Feelings', 'Sick', 'I feel sick', 'sick'],
    ['Feelings', 'Too loud', 'It is too loud', 'too-loud'],
    ['Feelings', 'Surprised', 'I am surprised', 'surprised'],
    ['Feelings', 'Love', 'I love you', 'love'],

    // -------------------------------------------------------------- Actions
    ['Actions', 'Play', 'I want to play', 'play'],
    ['Actions', 'Stop', 'Stop, please', 'stop'],
    ['Actions', 'More', 'More, please', 'more'],
    ['Actions', 'Go', 'Let\'s go', 'go'],
    ['Actions', 'Look', 'Look at this', 'look'],
    ['Actions', 'Yes', 'Yes', 'yes'],
    ['Actions', 'No', 'No', 'no'],
    ['Actions', 'Finished', 'I am finished', 'finished'],
    ['Actions', 'Wait', 'Please wait', 'wait'],
    ['Actions', 'Hug', 'I want a hug', 'hug'],
    ['Actions', 'Read', 'Let\'s read a book', 'read'],
    ['Actions', 'Music', 'I want to listen to music', 'music'],
    ['Actions', 'Watch TV', 'I want to watch TV', 'watch-tv'],

    // --------------------------------------------------------------- People
    ['People', 'Mom', 'I want Mom', 'mom'],
    ['People', 'Dad', 'I want Dad', 'dad'],
    ['People', 'Teacher', 'I want my teacher', 'teacher'],
    ['People', 'Friend', 'I want my friend', 'friend'],
    ['People', 'Me', 'It is my turn', 'me'],
    ['People', 'Grandma', 'I want Grandma', 'grandma'],
    ['People', 'Grandpa', 'I want Grandpa', 'grandpa'],
    ['People', 'Brother', 'I want my brother', 'brother'],
    ['People', 'Sister', 'I want my sister', 'sister'],
    ['People', 'Doctor', 'I want to see the doctor', 'doctor'],

    // ------------------------------------------------------- Food & Drinks
    ['Food & Drinks', 'Water', 'I want water', 'water'],
    ['Food & Drinks', 'Milk', 'I want milk', 'milk'],
    ['Food & Drinks', 'Juice', 'I want juice', 'juice'],
    ['Food & Drinks', 'Rice', 'I want rice', 'rice'],
    ['Food & Drinks', 'Noodles', 'I want noodles', 'noodles'],
    ['Food & Drinks', 'Bread', 'I want bread', 'bread'],
    ['Food & Drinks', 'Fruit', 'I want fruit', 'fruit'],
    ['Food & Drinks', 'Biscuit', 'I want a biscuit', 'biscuit'],
    ['Food & Drinks', 'Ice cream', 'I want ice cream', 'ice-cream'],

    // --------------------------------------------------------------- Places
    ['Places', 'Home', 'I want to go home', 'home'],
    ['Places', 'School', 'Let\'s go to school', 'school'],
    ['Places', 'Park', 'I want to go to the park', 'park'],
    ['Places', 'Outside', 'I want to go outside', 'outside'],
    ['Places', 'Car', 'Let\'s go in the car', 'car'],
    ['Places', 'Shop', 'Let\'s go to the shop', 'shop'],
    ['Places', 'Bedroom', 'I want to go to my room', 'bedroom'],
];
