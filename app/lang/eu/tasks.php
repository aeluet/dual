<?php

return [
    'types' => [
        'instructor' => 'Osatu instruktorearen datuak',
        'documents' => 'Igo dokumentuak',
        'plan' => 'Banakako plana',
        'follow_up' => 'Jarraipena',
        'evaluation' => 'Azken ebaluazioa',
        'report' => 'PDF txostena',
        'send_access' => 'Bidali sarbidea ikasleari',
        'reflection_meeting' => 'Ikaslearekin hitz egin bere hausnarketaz',
    ],
    'statuses' => ['pending' => 'Egiteko', 'done' => 'Eginda', 'cancelled' => 'Bertan behera'],
    'state' => [
        'overdue' => 'Epea pasata',
        'due_soon' => '2 egun edo gutxiago',
        'this_week' => 'Aste honetan',
        'with_margin' => 'Denbora badago',
        'done' => 'Eginda',
    ],

    // E8
    'labels' => [
        'follow_up' => ':n/:total jarraipena',
        'reflection_meeting' => ':Month hausnarketa: ikaslearekin hitz egin',
    ],
    'next' => [
        'column' => 'Hurrengo zeregina',
        'none' => 'Ez dago zereginik egiteko',
    ],
    'nav' => [
        'my_tasks' => 'Nire zereginak',
        'admin_overview' => 'Egitekoak',
    ],
    'my' => [
        'title' => 'Nire zereginak',
        'show_done' => 'Erakutsi egindako zereginak ere',
        'empty' => 'Ez duzu zereginik egiteko. Ikasle baten fitxa osatuta dagoenean agertzen dira zereginak.',
        'caption' => 'Zereginak: :state',
        'task' => 'Zeregina',
        'student' => 'Ikaslea',
        'due_on' => 'Epemuga',
        'actions' => 'Ekintzak',
        'moved' => 'data eskuz aldatuta',
        'move' => 'Aldatu data',
        'move_title' => 'Aldatu jarraipenaren data',
        'move_body' => ':student: :task. Data berria ez da berriro kalkulatuko espedientearen datak aldatu arren.',
        'new_date' => 'Data berria',
        'rescheduled' => 'Data aldatu da: :date.',
    ],
    'admin' => [
        'title' => 'Egitekoak',
        'incomplete_title' => 'Osatu gabeko fitxak',
        'incomplete_empty' => 'Fitxa guztiak osatuta daude.',
        'cycle' => 'Zikloa',
        'missing' => 'Zer falta da',
        'overdue_title' => 'Duela :days egun baino gehiago epea pasatutako zereginak, tutoreka',
        'overdue_caption' => ':tutor: epea pasatutako zereginak',
        'overdue_empty' => 'Ez dago duela astebete baino gehiago epea pasatutako zereginik.',
        'days_late' => 'Atzerapen egunak',
    ],
    'reminder' => [
        'subject' => 'Miguel Altuna DUAL: «:task» laster amaitzen da',
        'greeting' => 'Kaixo!',
        'line' => ':student ikaslearen «:task» zereginaren epea :date egunean amaitzen da, eta oraindik egiteko dago.',
        'action' => 'Ireki nire zereginak',
        'footer' => 'Abisu hau behin bakarrik jasoko duzu zeregin bakoitzeko.',
    ],
];
