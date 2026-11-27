<?php

return [
    'roles' => [
        'admin' => 'Administratzailea',
        'tutor' => 'Tutorea',
        'student' => 'Ikaslea',
    ],

    'staff' => [
        'title' => 'Langileak',
        'invite_title' => 'Gonbidatu administratzaile edo tutore bat',
        'invite' => 'Bidali gonbidapena',
        'invited' => 'Gonbidapena bidali da.',
        'resend' => 'Berriro bidali',
        'resent' => 'Gonbidapena berriro bidali da. Aurreko esteka baliogabetu da.',
        'resend_confirm' => 'Gonbidapen berri bat bidaliko da :email helbidera eta aurrekoa baliogabetuko da. Jarraitu?',
        'confirm_title' => 'Gonbidapena bidali',
        'confirm_body' => 'Aktibazio-esteka bat bidaliko da :email helbidera. Esteka 7 egunez egongo da baliozko.',
        'table_caption' => 'Administratzaileak eta tutoreak',
        'empty' => 'Oraindik ez dago langilerik.',
        'active' => 'Aktibo',
        'pending' => 'Aktibatzeko zain',
        'fields' => [
            'name' => 'Izen-abizenak',
            'email' => 'Helbide elektronikoa',
            'roles' => 'Rolak',
            'status' => 'Egoera',
        ],
    ],

    'invitation' => [
        'too_many' => 'Gonbidapen gehiegi bidali dituzu ordu batean. Saiatu geroago.',
        'invalid' => [
            'token' => 'Esteka ez da baliozkoa.',
            'used' => 'Esteka hau dagoeneko erabili da. Hasi saioa zure pasahitzarekin.',
            'revoked' => 'Esteka hau baliogabetu egin da, beste bat bidali delako. Erabili azken mezuko esteka.',
            'expired' => 'Esteka iraungi egin da. Eskatu tutoreari edo administratzaileari beste bat.',
        ],
        'accept' => [
            'title' => 'Aktibatu zure kontua',
            'intro' => 'Kontua: :email. Aukeratu pasahitz bat aktibatzeko.',
            'submit' => 'Aktibatu kontua',
            'done' => 'Zure kontua aktibo dago. Hasi saioa.',
            'invalid_title' => 'Ezin da esteka hau erabili',
        ],
        'mail' => [
            'greeting' => 'Kaixo!',
            'action' => 'Aktibatu kontua',
            'expires' => 'Esteka :days egunez egongo da baliozko eta behin bakarrik erabil daiteke.',
            'ignore' => 'Mezu hau espero ez bazenuen, ez egin ezer.',
            'staff' => [
                'subject' => 'Miguel Altuna DUAL: aktibatu zure kontua',
                'intro' => 'Kontu bat sortu dizugu ikastetxeko DUAL jarraipen-aplikazioan.',
            ],
            'student' => [
                'subject' => 'Miguel Altuna DUAL: zure sarbidea',
                'intro' => 'Zure tutoreak DUAL jarraipen-aplikaziorako sarbidea bidali dizu.',
            ],
        ],
    ],
];
