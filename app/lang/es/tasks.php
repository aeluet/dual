<?php

return [
    'types' => [
        'instructor' => 'Completar los datos del instructor',
        'documents' => 'Subir los documentos',
        'plan' => 'Plan individual',
        'follow_up' => 'Seguimiento',
        'evaluation' => 'Evaluación final',
        'report' => 'Informe PDF',
        'send_access' => 'Enviar acceso al alumno',
        'reflection_meeting' => 'Hablar con el alumno sobre su reflexión',
    ],
    'statuses' => ['pending' => 'Pendiente', 'done' => 'Hecha', 'cancelled' => 'Cancelada'],
    'state' => [
        'overdue' => 'Vencida',
        'due_soon' => 'Vence en ≤ 2 días',
        'this_week' => 'Esta semana',
        'with_margin' => 'Con margen',
        'done' => 'Hecha',
    ],

    // E8
    'labels' => [
        'follow_up' => 'Seguimiento :n/:total',
        'reflection_meeting' => 'Reflexión de :month: hablar con el alumno',
    ],
    'next' => [
        'column' => 'Próxima tarea',
        'none' => 'Sin tareas pendientes',
    ],
    'nav' => [
        'my_tasks' => 'Mis tareas',
        'admin_overview' => 'Pendientes',
    ],
    'my' => [
        'title' => 'Mis tareas',
        'show_done' => 'Mostrar también las tareas hechas',
        'empty' => 'No tienes tareas pendientes. Las tareas aparecen cuando la ficha de un alumno está completa.',
        'caption' => 'Tareas: :state',
        'task' => 'Tarea',
        'student' => 'Alumno/a',
        'due_on' => 'Fecha límite',
        'actions' => 'Acciones',
        'moved' => 'fecha cambiada a mano',
        'move' => 'Cambiar la fecha',
        'move_title' => 'Cambiar la fecha del seguimiento',
        'move_body' => ':task de :student. La nueva fecha no se recalculará aunque cambien las fechas del expediente.',
        'new_date' => 'Nueva fecha',
        'rescheduled' => 'Fecha cambiada al :date.',
    ],
    'admin' => [
        'title' => 'Pendientes',
        'incomplete_title' => 'Fichas incompletas',
        'incomplete_empty' => 'Todas las fichas están completas.',
        'cycle' => 'Ciclo',
        'missing' => 'Qué falta',
        'overdue_title' => 'Tareas vencidas hace más de :days días, por tutor/a',
        'overdue_caption' => 'Tareas vencidas de :tutor',
        'overdue_empty' => 'No hay tareas vencidas hace más de una semana.',
        'days_late' => 'Días de retraso',
    ],
    'reminder' => [
        'subject' => 'Miguel Altuna DUAL: «:task» vence pronto',
        'greeting' => '¡Hola!',
        'line' => 'La tarea «:task» de :student vence el :date y sigue pendiente.',
        'action' => 'Abrir mis tareas',
        'footer' => 'Recibirás este aviso una sola vez por tarea.',
    ],
];
