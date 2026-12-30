<?php

/*
| Option lists of JKM BPPOKU (Pindaan 2019) Bahagian A – Biodata Pemohon.
| Keys are the stored values; labels show the English text with the form's
| Malay wording in brackets. Used by ChildProfileController (P001, UC02).
*/
return [
    'marital_status' => [
        'Not married' => 'Not married',
        'Married' => 'Married',
        'Widowed' => 'Widowed',
        'Divorced' => 'Divorced',
        'Separated' => 'Separated',
        'No information' => 'No information',
    ],

    'education_level' => [
        'No schooling' => 'No schooling',
        'Pre-school' => 'Pre-school',
        'Primary school' => 'Primary school',
        'Secondary school' => 'Secondary school',
        'Vocational college' => 'Vocational / technical college',
        'Certificate' => 'Certificate',
        'Diploma' => 'Diploma',
        'Bachelor' => "Bachelor's degree",
        'Master' => "Master's degree",
        'PhD' => 'Doctorate',
        'Other' => 'Other, please state',
    ],

    'employment_sector' => [
        'Not applicable' => 'Not applicable',
        'Government' => 'Government',
        'Statutory body' => 'Statutory body',
        'Private' => 'Private',
        'NGO' => 'Non-governmental organisation',
        'Self-employed' => 'Self-employed',
    ],

    'employment_status' => [
        'Not working' => 'Not working',
        'Employer' => 'Employer',
        'Government employee' => 'Government employee',
        'Private employee' => 'Private employee',
        'Self-employed' => 'Self-employed',
        'Retiree' => 'Retiree',
    ],

    'income_range' => [
        'Below RM500' => 'Below RM500.00',
        'RM500-RM999' => 'RM500.00 – RM999.00',
        'RM1000-RM1999' => 'RM1,000.00 – RM1,999.00',
        'RM2000-RM2999' => 'RM2,000.00 – RM2,999.00',
        'RM3000-RM3999' => 'RM3,000.00 – RM3,999.00',
        'RM4000 and above' => 'RM4,000.00 and above',
    ],

    'nationality' => [
        'Malaysia' => 'Malaysia',
        'Other' => 'Other, please state',
    ],

    // Maklumat Waris Terdekat – Hubungan
    'relationship' => [
        'Mother' => 'Mother',
        'Father' => 'Father',
        'Spouse' => 'Husband / wife',
        'Guardian' => 'Guardian',
        'Sibling' => 'Sibling',
        'Other' => 'Other, please state',
    ],

    'states' => [
        'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
        'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
        'W.P. Kuala Lumpur', 'W.P. Labuan', 'W.P. Putrajaya',
    ],
];
