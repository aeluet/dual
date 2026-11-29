<?php

// E16 · RF-TAR-07: weekly digest and notification preferences.
return [
    'nav' => [
        'preferences' => 'Avisos',
    ],

    'mail' => [
        'subject' => 'Miguel Altuna DUAL: resumen de la semana (:week)',
        'greeting' => '¡Hola!',
        'intro' => 'Este es el resumen de la semana del :week:',
        'lines' => [
            'tasks_overdue' => 'Tareas vencidas: :count',
            'tasks_this_week' => 'Tareas que vencen esta semana: :count',
            'follow_ups_overdue' => 'Seguimientos vencidos: :count',
            'follow_ups_upcoming' => 'Seguimientos de los próximos :days días: :count',
            'evaluations_pending' => 'Evaluaciones finales pendientes (incluidos los próximos :days días): :count',
        ],
        'action' => 'Abrir mis tareas',
        'footer' => 'Este resumen se envía una vez por semana y solo si hay algo pendiente. Puedes desactivarlo en «Avisos» dentro de la aplicación.',
    ],

    'preferences' => [
        'title' => 'Avisos',
        'legend' => 'Avisos por correo electrónico',
        'weekly_digest' => 'Quiero recibir el resumen semanal',
        'weekly_digest_hint' => ':day hacia las :time: tareas vencidas y de esta semana, próximos seguimientos y evaluaciones pendientes (solo los números).',
        'reminders_note' => 'Los avisos de tareas (2 días antes del vencimiento) se envían siempre.',
        'save' => 'Guardar',
        'saved' => 'Se han guardado tus preferencias de avisos.',
    ],

    'days' => [
        1 => 'Los lunes',
        2 => 'Los martes',
        3 => 'Los miércoles',
        4 => 'Los jueves',
        5 => 'Los viernes',
        6 => 'Los sábados',
        7 => 'Los domingos',
    ],
];
