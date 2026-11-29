<?php

// E13 · Evaluación final (RF-EVA-*). Textos de la ficha: "Prompt-a Aplikazioa.md" (Ebaluazio orria).
return [
    'statuses' => [
        'draft' => 'Borrador',
        'completed' => 'Completada',
        'closed' => 'Cerrada',
    ],

    // RF-EVA-02: escala de los resultados de aprendizaje (ficha, hoja 2, "Criterios para la evaluación").
    'scale' => [
        0 => 'No ha realizado ningún aprendizaje en esta tarea (puede que no haya hecho la actividad de aprendizaje correspondiente)',
        3 => 'Necesita apoyo continuo para realizar correctamente las tareas',
        5 => 'Necesita todavía algún apoyo o control en la realización de las tareas',
        8 => 'Es completamente autónomo en la realización de las tareas',
        10 => 'Es capaz de formar a otras personas en el desempeño de las tareas',
    ],

    'levels' => [
        'CFGS' => 'Título de Técnico Superior',
        'CFGM' => 'Título de Técnico',
    ],

    // Ficha bilingüe (PDF). Cada etiqueta se imprime como "eu / es".
    'pdf' => [
        'document_title' => 'Ficha de evaluación',
        'heading' => 'Ficha de evaluación',
        'cycle_line' => 'Ciclo formativo ":cycle"',
        'period' => 'Evaluación del periodo: curso :year',
        'student_section' => 'Identificación del alumno o alumna',
        'last_names' => 'Apellidos',
        'first_name' => 'Nombre',
        'dni' => 'DNI',
        'company_section' => 'Identificación de la empresa',
        'centre_section' => 'Identificación del centro de formación',
        'company' => 'Empresa',
        'centre' => 'Centro de formación',
        'address' => 'Dirección',
        'instructor' => 'Persona instructora',
        'tutor' => 'Persona tutora',
        'full_name' => 'Nombre y apellidos',
        'phone' => 'Nº teléfono',
        'email' => 'Correo electrónico',
        'sheet' => 'Hoja :number',
        'competencies_title' => 'Evaluación de las competencias personales y sociales',
        'competencies_subtitle' => ':level en ":cycle"',
        'same_grade_note' => 'La misma nota en todos los módulos desarrollados en la empresa',
        'marked_note' => 'La nota está marcada con una X',
        'competency' => 'Competencia',
        'grade' => 'Nota',
        'final_title' => 'Notas finales',
        'module' => 'Módulo',
        'col_outcomes' => 'Resultados de aprendizaje (:weight%)',
        'col_competencies' => 'Competencias personales y sociales (:weight%)',
        'col_company' => 'Nota global',
        'col_contribution' => 'Aportación a la nota del módulo (:weight%)',
        'company_note' => 'La nota de la empresa tendrá un peso del :weight% sobre la nota final del módulo',
        'average' => 'Media de las competencias',
        'global' => 'Apreciación global',
        'board_note' => 'El instructor o instructora de la empresa, junto con el tutor o tutora del centro, determinan conjuntamente las notas que figuran arriba, las cuales proponen a la Junta de evaluación, notas que corresponden al conjunto de periodos de formación en la empresa.',
        'signatures' => 'Nombres y firmas',
        'date' => 'Fecha',
        'instructor_signature' => 'Persona instructora de la empresa',
        'tutor_signature' => 'Persona tutora del centro',
        'logo_placeholder' => 'Logo',
        'page' => 'Página',
        'sample' => 'EJEMPLO · datos ficticios',
        'not_graded' => '—',
    ],
];
