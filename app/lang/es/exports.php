<?php

// E16 · bulk Excel exports (ADR-0021).
return [
    'nav' => [
        'exports' => 'Exportaciones',
    ],

    'title' => 'Exportaciones',
    'intro' => 'Los ficheros se generan en segundo plano, recibirás un correo cuando estén listos y se borran a las :hours horas. Solo tú puedes descargarlos. No incluyen DNI ni teléfonos.',
    'new_title' => 'Nueva exportación',
    'year' => 'Curso',
    'all_years' => 'Todos los cursos',
    'request' => 'Generar Excel',
    'requested' => 'Se está generando «:kind». Te avisaremos por correo cuando esté listo.',
    'queued_list' => 'La lista tiene :count expedientes: se generará en segundo plano y te avisaremos por correo. La encontrarás en «Exportaciones».',
    'list_hint' => 'Para exportar la lista de expedientes con otros filtros (ciclo, tutor, estado…), usa «Exportar a Excel» en la lista de alumnos.',
    'mine_title' => 'Mis exportaciones',
    'empty' => 'Todavía no has pedido ninguna exportación.',
    'requested_at' => 'Pedida el :date',
    'expires_at' => 'disponible hasta el :date',
    'rows' => '{0} sin filas|{1} 1 fila|[2,*] :count filas',
    'download' => 'Descargar',
    'no_tutor' => 'Sin tutor',

    'kinds' => [
        'placements' => 'Lista de expedientes',
        'tutor_workload' => 'Carga de cada tutor',
        'cycle_status' => 'Estado por ciclo',
    ],

    'descriptions' => [
        'placements' => 'Todos los expedientes del curso: alumno, ciclo, empresa, modalidad, fechas, estado y tutor.',
        'tutor_workload' => 'Por tutor: sus ciclos, expedientes por estado y modalidad, y tareas pendientes y vencidas.',
        'cycle_status' => 'Por ciclo: tareas, seguimientos y evaluaciones finales según su estado (solo recuentos).',
    ],

    'statuses' => [
        'pending' => 'Generándose',
        'ready' => 'Lista',
        'failed' => 'Ha fallado',
        'expired' => 'Caducada',
    ],

    'columns' => [
        'tutor' => 'Tutor',
        'cycles' => 'Ciclos',
        'cycle' => 'Ciclo',
        'cycle_name' => 'Nombre del ciclo',
        'placements' => 'Expedientes',
        'pendiente_inicio' => 'Pendiente de inicio',
        'plan_pendiente' => 'Plan pendiente',
        'en_curso' => 'En curso',
        'evaluacion_pendiente' => 'Evaluación pendiente',
        'cerrado' => 'Cerrados',
        'baja' => 'Bajas',
        'orokorra' => 'Orokorra',
        'intentsiboa' => 'Intentsiboa',
        'tasks_pending' => 'Tareas pendientes',
        'tasks_overdue' => 'Tareas vencidas',
        'tasks_done' => 'Tareas hechas',
        'follow_ups_pending' => 'Seguimientos pendientes',
        'follow_ups_open' => 'Seguimientos abiertos',
        'follow_ups_closed' => 'Seguimientos cerrados',
        'evaluations_none' => 'Sin evaluación',
        'evaluations_draft' => 'Evaluación en borrador',
        'evaluations_completed' => 'Evaluación completada',
        'evaluations_closed' => 'Evaluación cerrada',
    ],

    'mail' => [
        'subject' => 'Miguel Altuna DUAL: tu exportación «:kind» está lista',
        'greeting' => '¡Hola!',
        'line' => 'La exportación «:kind» ya está lista. Podrás descargarla hasta el :date.',
        'action' => 'Abrir exportaciones',
        'footer' => 'Por seguridad, el fichero no va adjunto: descárgalo desde la aplicación.',
    ],
];
