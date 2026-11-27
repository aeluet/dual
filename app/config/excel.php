<?php

use App\Support\Spreadsheet\FormulaSafeValueBinder;

/*
| laravel-excel: only the keys we change; the package merges its defaults for the rest.
| M2 (ADR-0017): exports bind every value as text and never as a formula.
*/
return [
    'value_binder' => [
        'default' => FormulaSafeValueBinder::class,
    ],
];
