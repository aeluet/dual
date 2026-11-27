<?php

return [
    'kinds' => ['placements' => 'Expedientes', 'calendar' => 'Calendario', 'outcomes' => 'Resultados de aprendizaje'],
    'run_statuses' => [
        'uploaded' => 'Subido',
        'parsing' => 'Leyendo',
        'parsed' => 'Vista previa lista',
        'applying' => 'Aplicando',
        'applied' => 'Aplicado',
        'failed' => 'Ha fallado',
        'discarded' => 'Descartado',
    ],
    'row_actions' => [
        'create' => 'Crear',
        'update' => 'Actualizar',
        'unchanged' => 'Sin cambios',
        'error' => 'Error',
        'conflict' => 'Conflicto',
        'pending_match' => 'Pendiente de emparejar',
        'deactivate' => 'Desactivar',
    ],
    'row_statuses' => [
        'pending' => 'Pendiente',
        'resolved' => 'Resuelta',
        'applied' => 'Aplicada',
        'discarded' => 'Descartada',
        'failed' => 'Ha fallado',
    ],
    'row_resolutions' => ['update' => 'Actualizar', 'discard' => 'Descartar', 'link' => 'Vincular', 'match' => 'Emparejar'],
];
