<?php

// Shared import vocabulary (E1). E3/E4 add their own files (import_placements.php, import_calendar.php).
return [
    'kinds' => ['placements' => 'Espedienteak', 'calendar' => 'Egutegia', 'outcomes' => 'Ikaskuntza-emaitzak'],
    'run_statuses' => [
        'uploaded' => 'Igota',
        'parsing' => 'Irakurtzen',
        'parsed' => 'Aurrebista prest',
        'applying' => 'Aplikatzen',
        'applied' => 'Aplikatuta',
        'failed' => 'Huts egin du',
        'discarded' => 'Baztertuta',
    ],
    'row_actions' => [
        'create' => 'Sortu',
        'update' => 'Eguneratu',
        'unchanged' => 'Aldaketarik gabe',
        'error' => 'Errorea',
        'conflict' => 'Gatazka',
        'pending_match' => 'Parekatzeko zain',
        'deactivate' => 'Desaktibatu',
    ],
    'row_statuses' => [
        'pending' => 'Zain',
        'resolved' => 'Ebatzita',
        'applied' => 'Aplikatuta',
        'discarded' => 'Baztertuta',
        'failed' => 'Huts egin du',
    ],
    'row_resolutions' => ['update' => 'Eguneratu', 'discard' => 'Baztertu', 'link' => 'Lotu', 'match' => 'Parekatu'],
];
