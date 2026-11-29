<?php

// E16 · RF-TAR-07: weekly digest and notification preferences.
return [
    'mail' => [
        'subject' => 'Miguel Altuna DUAL: astearen laburpena (:week)',
        'greeting' => 'Kaixo!',
        'intro' => 'Hona hemen :week asteko laburpena:',
        'lines' => [
            'tasks_overdue' => 'Epez kanpoko zereginak: :count',
            'tasks_this_week' => 'Aste honetan amaitzen diren zereginak: :count',
            'follow_ups_overdue' => 'Epez kanpoko jarraipenak: :count',
            'follow_ups_upcoming' => 'Hurrengo :days egunetako jarraipenak: :count',
            'evaluations_pending' => 'Egiteko dauden azken ebaluazioak (hurrengo :days egunak barne): :count',
        ],
        'action' => 'Ireki nire zereginak',
        'footer' => 'Laburpen hau astean behin bidaltzen da, egiteko zerbait dagoenean bakarrik. «Nire zereginak» › «Posta elektronikoko abisuak» atalean desaktiba dezakezu.',
    ],

    'preferences' => [
        'link' => 'Posta elektronikoko abisuak',
        'title' => 'Jakinarazpenak',
        'legend' => 'Posta elektronikoko abisuak',
        'weekly_digest' => 'Astearen laburpena jaso nahi dut',
        'weekly_digest_hint' => ':day, :time inguruan: epez kanpoko eta aste honetako zereginak, hurrengo jarraipenak eta egiteko dauden ebaluazioak (zenbakiak bakarrik).',
        'reminders_note' => 'Zereginen abisuak (epea amaitu baino 2 egun lehenago) beti bidaltzen dira.',
        'save' => 'Gorde',
        'saved' => 'Jakinarazpenen hobespenak gorde dira.',
    ],

    'days' => [
        1 => 'Astelehenetan',
        2 => 'Asteartetan',
        3 => 'Asteazkenetan',
        4 => 'Ostegunetan',
        5 => 'Ostiraletan',
        6 => 'Larunbatetan',
        7 => 'Igandeetan',
    ],
];
