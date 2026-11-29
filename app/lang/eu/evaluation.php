<?php

// E13 · Azken ebaluazioa (RF-EVA-*). Fitxaren testuak: "Prompt-a Aplikazioa.md" (Ebaluazio orria).
return [
    'statuses' => [
        'draft' => 'Zirriborroa',
        'completed' => 'Osatuta',
        'closed' => 'Itxita',
    ],

    // RF-EVA-02: ikaskuntza-emaitzen eskala (fitxa, 2. orria, "Ebaluatzeko irizpideak").
    'scale' => [
        0 => 'Ez du ezer egin',
        3 => 'Etengabeko laguntza behar du',
        5 => 'Oraindik noizbehinka laguntza edo kontrola behar du',
        8 => 'Erabat autonomoa da',
        10 => 'Beste pertsona batzuei irakasteko gai da',
    ],

    'levels' => [
        'CFGS' => 'Goi-mailako teknikari titulua',
        'CFGM' => 'Teknikari titulua',
    ],

    // Fitxa elebiduna (PDF). Etiketa bakoitza "eu / es" moduan inprimatzen da.
    'pdf' => [
        'document_title' => 'Ebaluazio fitxa',
        'heading' => 'Ebaluazio fitxa',
        'cycle_line' => '":cycle" heziketa zikloa',
        'period' => 'Ebaluazioa: :year ikasturtea',
        'student_section' => 'Ikaslearen datuak',
        'last_names' => 'Abizenak',
        'first_name' => 'Izena',
        'dni' => 'NAN',
        'company_section' => 'Enpresaren datuak',
        'centre_section' => 'Ikastetxearen datuak',
        'company' => 'Enpresa',
        'centre' => 'Ikastetxea',
        'address' => 'Helbidea',
        'instructor' => 'Instruktorea',
        'tutor' => 'Tutorea',
        'full_name' => 'Izen-abizenak',
        'phone' => 'Telefono zenbakia',
        'email' => 'Korreo elektronikoa',
        'sheet' => ':number. orria',
        'competencies_title' => 'Gaitasun pertsonalen eta gizarte gaitasunen ebaluazioa',
        'competencies_subtitle' => '":cycle" :level',
        'same_grade_note' => 'Nota berdina enpresan garatutako modulu guztietan',
        'marked_note' => 'Nota X batez markatuta dago',
        'competency' => 'Gaitasuna',
        'grade' => 'Nota',
        'final_title' => 'Azken notak',
        'module' => 'Modulua',
        'col_outcomes' => 'Ikaskuntza-emaitzak (%:weight)',
        'col_competencies' => 'Gaitasun pertsonalak eta gizarte gaitasunak (%:weight)',
        'col_company' => 'Nota osoa',
        'col_contribution' => 'Moduluaren notan (%:weight)',
        'company_note' => 'Enpresan emandako notak moduluaren notan %:weight-eko pisua izango du',
        'average' => 'Gaitasunen batez bestekoa',
        'global' => 'Iritzi orokorra',
        'board_note' => 'Enpresako instruktoreak, ikastetxeko tutorearekin batera, enpresako egonaldiari dagozkion notak proposatzen dizkio Ebaluazio Batzordeari (goian agertzen direnak).',
        'signatures' => 'Izenak eta sinadurak',
        'date' => 'Data',
        'instructor_signature' => 'Enpresako instruktorea',
        'tutor_signature' => 'Ikastetxeko tutorea',
        'logo_placeholder' => 'Logoa',
        'page' => 'Orria',
        'sample' => 'ADIBIDEA · datu fiktizioak',
        'not_graded' => '—',
    ],
];
