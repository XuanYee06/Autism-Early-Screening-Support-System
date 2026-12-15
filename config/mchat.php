<?php

/*
| The 20 official M-CHAT-R questions in order, as worded in the SDD (Figure 6.2.2.2).
| Based on the M-CHAT-R (Robins, Fein & Barton, 2009).
| For items 2, 5 and 12 a "Yes" answer is the at-risk answer; for all
| other items "No" is the at-risk answer.
|
| The live questionnaire is stored in the `mchat_questions` table and NGO staff
| edit it at /ngo/questions. This file is the official version: it fills the
| table on first migrate and is what "Restore official M-CHAT-R" goes back to.
*/
return [
    'reverse_items' => [2, 5, 12],

    // Official cut-offs: 0–2 Low, 3–7 Medium, 8–20 High.
    'low_max' => 2,
    'medium_max' => 7,

    'questions' => [
        1 => 'If you point at something far away, does your child look where you point?',
        2 => 'Have you ever wondered whether your child might not hear well?',
        3 => 'Does your child play pretend, for example feeding a doll or talking on a toy phone?',
        4 => 'Does your child like to climb on things, such as furniture or stairs?',
        5 => 'Does your child make unusual finger movements close to his or her eyes?',
        6 => 'Does your child point with one finger to ask for something or to get help?',
        7 => 'Does your child point with one finger to show you something interesting?',
        8 => 'Is your child interested in other children?',
        9 => 'Does your child bring or hold up things to show you, just to share and not to get help?',
        10 => 'Does your child respond when you call his or her name?',
        11 => 'When you smile at your child, does he or she smile back?',
        12 => 'Does your child get upset by everyday noises, such as a vacuum cleaner or loud music?',
        13 => 'Does your child walk?',
        14 => 'Does your child look you in the eye when you talk, play or dress him or her?',
        15 => 'Does your child try to copy what you do, such as waving bye-bye or clapping?',
        16 => 'If you turn your head to look at something, does your child look around to see what you are looking at?',
        17 => 'Does your child try to get you to watch him or her?',
        18 => 'Does your child understand simple instructions without you pointing or showing?',
        19 => 'If something new happens, does your child look at your face to see how you feel about it?',
        20 => 'Does your child like movement activities, such as being swung or bounced on your knee?',
    ],
];
