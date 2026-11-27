<?php

// E4 · Import of listado_informePracticasEspecSinObs-*.xls (spec §7.2).
return [
    'errors' => [
        'no_student' => 'Fila de periodo sin alumno: no hay ningún alumno antes en el mismo bloque.',
        'no_header' => 'Fila de datos antes de la cabecera "Ikaslea" del bloque.',
        'invalid_date' => 'La fecha de :column (":value") no es válida.',
        'invalid_time' => 'La hora ":value" no es válida.',
        'missing_dates' => 'Faltan las fechas de inicio o fin del periodo.',
        'dates_inverted' => 'La fecha de fin del periodo es anterior a la de inicio.',
        'unknown_cycle' => 'La especialidad ":name" no tiene equivalencia. Crea la equivalencia con el ciclo correcto en esta fila.',
    ],
    'warnings' => [
        'ambiguous' => 'Hay :count expedientes con el mismo nombre, empresa y ciclo. Elige el correcto a mano.',
        'company_mismatch' => 'El nombre coincide pero la empresa no. Comprueba que es el mismo alumno antes de emparejarlo.',
        'no_match' => 'No se ha encontrado ningún expediente con este nombre, empresa y ciclo. Elige uno a mano o descarta la fila.',
        'same_placement' => 'Otra fila del fichero apunta al mismo expediente. Elige a mano cuál corresponde.',
    ],
    'weekdays' => ['L' => 'L', 'M' => 'M', 'X' => 'X', 'J' => 'J', 'V' => 'V', 'S' => 'S', 'D' => 'D'],
    'preview' => [
        'c17' => 'Este listado no trae DNI: los periodos se emparejan por nombre, empresa y ciclo. Solo se acepta una pareja única; el resto queda pendiente. Si puedes, pide al Departamento el listado con DNI.',
        'facts' => 'Curso :year · :blocks bloques (:empty vacíos) · :periods periodos.',
        'no_student' => '(sin alumno)',
        'periods' => '{1} :count periodo|[0,*] :count periodos',
        'rotating' => 'turnos rotativos',
        'hours' => ':day h/día · :total h',
        'matched_to' => 'Expediente: :name (:company)',
        'choose' => 'Expediente al que corresponde',
        'choose_placeholder' => 'Elige el expediente…',
        'no_options' => 'No hay expedientes de este ciclo en el curso. Importa primero los expedientes.',
    ],
];
