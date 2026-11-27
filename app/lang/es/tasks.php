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
    ],
    'statuses' => ['pending' => 'Pendiente', 'done' => 'Hecha', 'cancelled' => 'Cancelada'],
    'state' => [
        'overdue' => 'Vencida',
        'due_soon' => 'Vence en ≤ 2 días',
        'this_week' => 'Esta semana',
        'with_margin' => 'Con margen',
        'done' => 'Hecha',
    ],
];
