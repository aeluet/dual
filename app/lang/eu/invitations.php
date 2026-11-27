<?php

// E7 · ikaslearen sarbidea (RF-AUT-02…07, SEC-27).
return [
    'nav' => [
        'student_access' => 'Ikasleen sarbidea',
    ],
    'too_many' => 'Azken orduan 30 sarbide bidali dituzu. Itxaron pixka bat eta saiatu berriro.',
    'state' => [
        'sent_on' => 'Bidalita (:date)',
    ],
    'reasons' => [
        'no_email' => 'Emaila falta da',
        'already_active' => 'Ikasleak kontua aktibatuta du jada',
        'email_taken' => 'Email hori beste kontu batena da. Berrikusi ikaslearen emaila.',
    ],
    'fields' => [
        'student' => 'Ikaslea',
        'email' => 'Emaila',
        'status' => 'Sarbidea',
    ],
    'button' => [
        'title' => 'Ikaslearen sarbidea',
        'status' => 'Egoera',
        'send' => 'Bidali sarbidea ikasleari',
        'resend' => 'Bidali berriro sarbidea',
        'why_disabled' => 'Oraindik ezin da bidali:',
        'not_possible' => 'Ezin da sarbidea bidali: :reasons',
        'sent' => 'Sarbidea bidali zaio ikasleari.',
        'resent' => 'Sarbidea berriro bidali da. Aurreko estekak ez du balio.',
    ],
    'confirm' => [
        'title' => 'Bidali sarbidea ikasleari',
        'title_resend' => 'Bidali berriro sarbidea',
        'body' => ':name ikasleari esteka bat bidaliko zaio :email helbidera, bere pasahitza sortzeko. Estekak :days egunez balio du eta behin bakarrik erabil daiteke.',
        'resend_note' => 'Lehen bidalitako estekak ez du gehiago funtzionatuko.',
    ],
    'bulk' => [
        'title' => 'Ikasleen sarbidea',
        'intro' => 'Hemen ikusten duzu zure ikasleen sarbidearen egoera. Ikasle bakoitzaren sarbidea bere fitxatik ere bidal daiteke.',
        'action_title' => 'Denei bidaltzea',
        'count' => '{0} Fitxa osatuta duen ikasle bat ere ez dago sarbidearen zain.|{1} Ikasle batek du fitxa osatuta, emaila eta konturik ez.|[2,*] :count ikaslek dute fitxa osatuta, emaila eta konturik ez.',
        'send' => 'Bidali sarbidea denei',
        'none' => 'Ez dago sarbidea bidaltzeko ikaslerik.',
        'confirm_title' => 'Bidali sarbidea denei',
        'confirm_body' => '{1} Sarbide esteka bat bidaliko zaio ikasle bati. Estekak :days egunez balio du.|[2,*] Sarbide esteka bat bidaliko zaie :count ikasleri, bakoitzari bere emailera. Estekek :days egunez balio dute.',
        'result' => 'Bidalitako sarbideak: :sent.',
        'failed' => 'Ezin izan dira :count bidali (berrikusi haien emaila fitxan).',
        'limited' => ':count bidali gabe geratu dira orduko 30en mugagatik; saiatu berriro geroago.',
        'table_caption' => 'Nire ikasleak eta haien sarbidea',
        'empty' => 'Oraindik ez duzu ikaslerik esleituta. Administrazioak esleitzen ditu tutoreak.',
    ],
    'privacy' => [
        'title' => 'Kontua aktibatu aurretik: zure datuak',
        'intro' => 'Aplikazio hau zure ikastetxeak, CIFP Miguel Altuna LHIIk, erabiltzen du enpresan egiten duzun DUAL prestakuntzaren jarraipena egiteko.',
        'items' => [
            'what' => 'Zer datu: zure izena, zure ikasketak, enpresa, zure tutorea eta prestakuntzaren dokumentuak eta balorazioak.',
            'who' => 'Nork ikusten ditu: zuk, ikastetxeko zure tutoreak eta ikastetxeko administrazioak. Enpresa ez da aplikaziora sartzen.',
            'why' => 'Zertarako: zure DUAL prestakuntzaren jarraipenerako eta ebaluaziorako bakarrik.',
            'how_long' => 'Zenbat denbora: ikasturtea amaitu eta :years urtera ezabatzen dira.',
            'minors' => '18 urte baino gutxiago badituzu: testu hau zure familiari erakuts diezaiokezu. Zuk eta zure familiak idazkaritzan eska dezakezue zure datuak ikustea, zuzentzea edo ezabatzea.',
        ],
        'pending_dpo' => 'Behin-behineko testua, Datuak Babesteko Ordezkariak balioztatu behar du.',
    ],
    'dev' => [
        'title' => 'Espedientearen osagaien aurrebista',
    ],
];
