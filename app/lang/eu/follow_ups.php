<?php

return [
    'statuses' => ['open' => 'Irekita', 'closed' => 'Itxita'],
    'types' => [
        'presential' => 'Aurrez aurre',
        'video_call' => 'Bideo-deia',
        'phone' => 'Telefonoa',
        'email' => 'Posta elektronikoa',
    ],

    // E9 · Jarraipenak (RF-SEG-01…05)
    'attendees' => [
        'student' => 'Ikaslea',
        'instructor' => 'Enpresako instruktorea',
    ],
    'fields' => [
        'due_on' => 'Aurreikusitako data',
        'held_on' => 'Jarraipenaren data',
        'type' => 'Mota',
        'attendees' => 'Parte-hartzaileak',
        'instructor' => 'Data horretako instruktorea',
        'observations' => 'Oharrak',
        'has_incident' => 'Gorabehera bat dago',
        'incidents' => 'Gorabeherak',
        'agreements' => 'Akordioak',
        'closed_at' => 'Itxiera',
    ],
    'panel' => [
        'title' => 'Jarraipenak',
        'intro' => 'Espediente bakoitzak 3 jarraipen ditu. Zirriborro gisa gorde dezakezu eta osatuta dagoenean itxi: ixtean, haren zeregina eginda geratzen da.',
        'fill' => 'Bete',
        'continue' => 'Jarraitu',
        'save_draft' => 'Gorde zirriborroa',
        'close' => 'Itxi jarraipena',
        'reopen' => 'Berriro ireki',
        'saved' => ':label zirriborro gisa gorde da.',
        'closed' => ':label itxi da. Haren zeregina eginda dago.',
        'reopened' => ':label berriro ireki da. Haren zeregina berriro dago egiteko.',
        'closed_hint' => 'Itxitako jarraipena ezin da aldatu. Zuzentzeko, ireki berriro; historialean erregistratuta geratuko da.',
        'held_on_hint' => 'Bilera egin zen eguna. Ixteko, ezin da gaur baino geroagokoa izan.',
        'attendees_hint' => 'Zutaz gain, nork parte hartu zuen.',
        'has_incident_hint' => 'Markatzen baduzu, administrazioak bere hasieran ikusiko du jarraipen honek gorabehera bat duela (ez du testua ikusiko).',
        'instructor_on_date' => 'Data horretako instruktorea: :name',
        'no_instructor_on_date' => 'Espedienteak ez du instruktorerik data horretan.',
        'only_tutor' => 'Tutorea bakarrik',
        'incident_yes' => 'Gorabeherarekin',
        'incident_no' => 'Ez',
        'history' => 'Historiala',
    ],
    'events' => [
        'follow_up_closed' => 'itxita',
        'follow_up_reopened' => 'berriro irekita',
    ],
    'dialogs' => [
        'close_title' => 'Jarraipena itxi?',
        'close_body' => ':label gorde eta itxi egingo da, eta haren zeregina eginda geratuko da. Gero ezin izango da aldatu berriro ireki gabe.',
        'reopen_title' => 'Jarraipena berriro ireki?',
        'reopen_body' => ':label berriro irekiko da editatzeko, eta haren zeregina berriro egongo da egiteko. Berriro irekitzea historialean erregistratuko da zure izenarekin.',
    ],
    'outcomes' => [
        'title' => 'Landutako IEak eta betetze-maila (1–5)',
        'empty' => 'Banakako plana onartuta dagoenean, haren IEak agertuko dira hemen.',
    ],
    // P-1: config('dual.follow_ups.extra_fields') zerrendako eremu gehigarrien etiketak.
    'extra' => [],
];
