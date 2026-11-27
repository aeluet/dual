<?php

return [
    'statuses' => ['open' => 'Abierto', 'closed' => 'Cerrado'],
    'types' => [
        'presential' => 'Presencial',
        'video_call' => 'Videollamada',
        'phone' => 'Teléfono',
        'email' => 'Correo electrónico',
    ],

    // E9 · Seguimientos (RF-SEG-01…05)
    'attendees' => [
        'student' => 'Alumno/a',
        'instructor' => 'Instructor/a de la empresa',
    ],
    'fields' => [
        'due_on' => 'Fecha prevista',
        'held_on' => 'Fecha del seguimiento',
        'type' => 'Tipo',
        'attendees' => 'Asistentes',
        'instructor' => 'Instructor en esa fecha',
        'observations' => 'Observaciones',
        'has_incident' => 'Hay una incidencia',
        'incidents' => 'Incidencias',
        'agreements' => 'Acuerdos',
        'closed_at' => 'Cerrado el',
    ],
    'panel' => [
        'title' => 'Seguimientos',
        'intro' => 'Cada expediente tiene 3 seguimientos. Puedes guardar un borrador y cerrarlo cuando esté completo: al cerrarlo, su tarea queda hecha.',
        'fill' => 'Rellenar',
        'continue' => 'Continuar',
        'save_draft' => 'Guardar borrador',
        'close' => 'Cerrar seguimiento',
        'reopen' => 'Reabrir',
        'saved' => ':label guardado como borrador.',
        'closed' => ':label cerrado. Su tarea queda hecha.',
        'reopened' => ':label reabierto. Su tarea vuelve a estar pendiente.',
        'closed_hint' => 'Un seguimiento cerrado no se puede modificar. Para corregirlo, reábrelo; quedará registrado en el historial.',
        'held_on_hint' => 'Día en que se hizo la reunión. Para cerrarlo no puede ser posterior a hoy.',
        'attendees_hint' => 'Además de ti, quién participó.',
        'has_incident_hint' => 'Si la marcas, la administración verá en su inicio que este seguimiento tiene una incidencia (no verá el texto).',
        'instructor_on_date' => 'Instructor en esa fecha: :name',
        'no_instructor_on_date' => 'El expediente no tiene instructor en esa fecha.',
        'only_tutor' => 'Solo el tutor',
        'incident_yes' => 'Con incidencia',
        'incident_no' => 'No',
        'history' => 'Historial',
    ],
    'events' => [
        'follow_up_closed' => 'cerrado',
        'follow_up_reopened' => 'reabierto',
    ],
    'dialogs' => [
        'close_title' => '¿Cerrar el seguimiento?',
        'close_body' => 'Se guardará y se cerrará :label, y su tarea quedará hecha. Después no se podrá modificar sin reabrirlo.',
        'reopen_title' => '¿Reabrir el seguimiento?',
        'reopen_body' => ':label volverá a estar abierto para editarlo y su tarea volverá a estar pendiente. La reapertura queda registrada en el historial con tu nombre.',
    ],
    'outcomes' => [
        'title' => 'IE trabajados y grado de cumplimiento (1–5)',
        'empty' => 'Aquí aparecerán los IE del plan individual cuando esté aprobado.',
    ],
    // P-1: labels of the extra fields listed in config('dual.follow_ups.extra_fields').
    'extra' => [],
];
