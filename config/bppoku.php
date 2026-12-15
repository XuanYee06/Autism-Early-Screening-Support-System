<?php

/*
| Option lists of JKM BPPOKU (Pindaan 2019) Bahagian A – Biodata Pemohon.
| Keys are the stored values; labels show the English text with the form's
| Malay wording in brackets. Used by ChildProfileController (P001, UC02).
*/
return [
    'marital_status' => [
        'Not married' => 'Not married (Tidak Berkahwin)',
        'Married' => 'Married (Berkahwin)',
        'Widowed' => 'Widowed (Balu / Duda)',
        'Divorced' => 'Divorced (Bercerai)',
        'Separated' => 'Separated (Berpisah)',
        'No information' => 'No information (Tiada Maklumat)',
    ],

    'education_level' => [
        'No schooling' => 'No schooling (Tidak bersekolah)',
        'Pre-school' => 'Pre-school (Pra-Sekolah)',
        'Primary school' => 'Primary school (Sekolah Rendah)',
        'Secondary school' => 'Secondary school (Sekolah Menengah)',
        'Vocational college' => 'Vocational / technical college (Kolej Vokasional / Teknik)',
        'Certificate' => 'Certificate (Sijil)',
        'Diploma' => 'Diploma',
        'Bachelor' => "Bachelor's degree (Sarjana Muda)",
        'Master' => "Master's degree (Sarjana)",
        'PhD' => 'Doctorate (Doktor Falsafah)',
        'Other' => 'Other, please state (Lain-lain, nyatakan)',
    ],

    'employment_sector' => [
        'Not applicable' => 'Not applicable (Tidak Berkenaan)',
        'Government' => 'Government (Kerajaan)',
        'Statutory body' => 'Statutory body (Badan berkanun)',
        'Private' => 'Private (Swasta)',
        'NGO' => 'Non-governmental organisation (Pertubuhan Bukan Kerajaan)',
        'Self-employed' => 'Self-employed (Bekerja sendiri)',
    ],

    'employment_status' => [
        'Not working' => 'Not working (Tidak Bekerja)',
        'Employer' => 'Employer (Majikan)',
        'Government employee' => 'Government employee (Pekerja Kerajaan)',
        'Private employee' => 'Private employee (Pekerja Swasta)',
        'Self-employed' => 'Self-employed (Bekerja Sendiri)',
        'Retiree' => 'Retiree (Pesara)',
    ],

    'income_range' => [
        'Below RM500' => 'Below RM500.00 (Di bawah RM500.00)',
        'RM500-RM999' => 'RM500.00 – RM999.00',
        'RM1000-RM1999' => 'RM1,000.00 – RM1,999.00',
        'RM2000-RM2999' => 'RM2,000.00 – RM2,999.00',
        'RM3000-RM3999' => 'RM3,000.00 – RM3,999.00',
        'RM4000 and above' => 'RM4,000.00 and above (RM4,000.00 dan ke atas)',
    ],

    'nationality' => [
        'Malaysia' => 'Malaysia',
        'Other' => 'Other, please state (Lain-lain, nyatakan)',
    ],

    // Maklumat Waris Terdekat – Hubungan
    'relationship' => [
        'Mother' => 'Mother (Ibu)',
        'Father' => 'Father (Bapa)',
        'Spouse' => 'Husband / wife (Suami / Isteri)',
        'Guardian' => 'Guardian (Penjaga)',
        'Sibling' => 'Sibling (Saudara Kandung)',
        'Other' => 'Other, please state (Lain-lain, nyatakan)',
    ],

    'states' => [
        'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
        'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
        'W.P. Kuala Lumpur', 'W.P. Labuan', 'W.P. Putrajaya',
    ],
];
