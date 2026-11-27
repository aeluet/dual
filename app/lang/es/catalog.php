<?php

return [
    'levels' => ['CFGM' => 'Grado medio (CFGM)', 'CFGS' => 'Grado superior (CFGS)'],
    'alias_sources' => [
        'xlsm_es' => 'Excel de expedientes (castellano)',
        'xls_eu' => 'Excel de calendario (euskera)',
        'ie_file' => 'Nombre del fichero de IE',
    ],
    'tutor_cycle_origins' => ['auto' => 'Automático', 'manual' => 'Manual'],

    // E2 · catalogue screens
    'nav' => ['catalog' => 'Catálogo', 'my_catalog' => 'Mis IE'],
    'active' => 'Activo',
    'inactive' => 'Desactivado',
    'edit' => 'Editar',
    'activate' => 'Activar',
    'deactivate' => 'Desactivar',
    'activated' => 'Activado.',
    'deactivated' => 'Desactivado. No se borra: los planes que ya lo usan no cambian.',
    'saved' => 'Cambios guardados.',
    'module_number' => 'MOD :number',
    'outcome_number' => 'MOD :module · IE :number',
    'outcome_short' => 'IE :number',

    'cycles' => [
        'title' => 'Ciclos y resultados de aprendizaje',
        'intro_admin' => 'Ciclos del centro, sus equivalencias en los Excel y su catálogo de módulos e IE. Los ciclos no se borran: se desactivan.',
        'intro_tutor' => 'Catálogo de módulos e IE de tus ciclos. Solo ves los ciclos que tienes asignados.',
        'new' => 'Nuevo ciclo',
        'edit_title' => 'Editar ciclo',
        'caption' => 'Ciclos',
        'open' => 'Ver catálogo',
        'saved' => 'Ciclo guardado.',
        'counts' => ':modules módulos · :outcomes IE · :aliases equivalencias',
        'empty_admin' => 'Aún no hay ciclos. Crea el primero con «Nuevo ciclo».',
        'empty_tutor' => 'Aún no tienes ciclos asignados. El administrador los asigna en «Asignación».',
        'fields' => [
            'code' => 'Código',
            'code_hint' => 'Letras y números, sin espacios (p. ej., WAG). Es el que aparece en IE_Ziklo_<CÓDIGO>.xlsx.',
            'name_eu' => 'Nombre (euskera)',
            'level' => 'Nivel',
            'active' => 'Ciclo activo',
            'content' => 'Contenido',
            'status' => 'Estado',
            'actions' => 'Acciones',
        ],
    ],

    'show' => [
        'title' => 'Catálogo',
        'intro' => 'Módulos y resultados de aprendizaje (IE) del ciclo. Están solo en euskera. Lo que desaparece se desactiva, nunca se borra.',
        'tutor_notice' => 'Los cambios que hagas se avisarán por email a los demás tutores del ciclo y al administrador.',
        'modules' => 'Módulos (:count)',
        'empty' => 'Este ciclo aún no tiene módulos. Importa el Excel de IE o añádelos a mano.',
        'new_module' => 'Añadir módulo',
        'new_outcome' => 'Añadir IE',
        'form' => [
            'module_new' => 'Nuevo módulo',
            'module_edit' => 'Editar módulo',
            'outcome_new' => 'Nuevo IE',
            'outcome_edit' => 'Editar IE',
        ],
    ],

    'fields' => [
        'number' => 'Número',
        'module_name' => 'Nombre del módulo',
        'outcome_text' => 'Texto del IE',
        'basque_only' => 'En euskera (los textos del catálogo solo están en euskera).',
        'active' => 'Activo',
    ],

    'aliases' => [
        'title' => 'Equivalencias en los Excel',
        'intro' => 'Nombres con los que aparece el ciclo en los ficheros importados. Se comparan sin mayúsculas, tildes ni signos.',
        'empty' => 'Este ciclo aún no tiene equivalencias.',
        'add' => 'Añadir equivalencia',
        'added' => 'Equivalencia añadida.',
        'removed' => 'Equivalencia eliminada.',
        'taken' => 'Ese nombre ya corresponde a otro ciclo.',
        'remove_confirm' => '¿Eliminar la equivalencia ":alias"? Las próximas importaciones con ese nombre darán error.',
        'fields' => [
            'alias' => 'Nombre en el Excel',
            'alias_hint' => 'Cópialo tal cual del fichero (p. ej., «Desarrollo De Aplicaciones Web»).',
            'source' => 'Fichero en el que aparece',
        ],
    ],

    'import' => [
        'title' => 'Importar IE (Excel)',
        'help' => 'Fichero IE_Ziklo_<CÓDIGO>.xlsx: solo se lee la columna A (líneas «MOD n_…» e «IE n. …»). Verás una vista previa con lo nuevo, lo cambiado y lo que desaparece.',
        'cycle' => 'Ciclo',
        'cycle_hint' => 'Se deduce del nombre del fichero si es IE_Ziklo_<CÓDIGO>.xlsx.',
        'cycle_placeholder' => 'Elige el ciclo…',
        'deduced' => 'Ciclo deducido del nombre del fichero. Compruébalo.',
        'facts' => 'El fichero tiene :modules módulos y :outcomes IE.',
        'reactivated' => 'Estaba desactivado y se volverá a activar.',
        'before' => 'Antes:',
        'errors' => [
            'outcome_without_module' => 'IE antes del primer módulo: falta la línea «MOD n_…» encima.',
            'duplicate_module' => 'El módulo :number está repetido (ya aparece en la fila :row).',
            'duplicate_outcome' => 'El IE :number está repetido en este módulo (ya aparece en la fila :row).',
        ],
    ],

    'notification' => [
        'subject' => 'DUAL: cambios en el catálogo de IE de :cycle',
        'changes' => [
            'import' => ':actor ha importado el catálogo de IE del ciclo :cycle (:count cambios).',
            'module' => ':actor ha cambiado un módulo del catálogo del ciclo :cycle.',
            'outcome' => ':actor ha cambiado un IE del catálogo del ciclo :cycle.',
        ],
        'action' => 'Ver el catálogo',
        'footer' => 'Recibes este aviso porque eres tutor/a de este ciclo o administrador/a.',
    ],
];
