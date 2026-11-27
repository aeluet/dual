<?php

namespace App\Support\Spreadsheet;

use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * M2 (ADR-0017): default value binder of laravel-excel. Every value is stored as text and a
 * string starting with "=" is NEVER stored as a formula (PhpSpreadsheet keeps it as a formula
 * unless formula conversion is on).
 */
class FormulaSafeValueBinder extends StringValueBinder
{
    public function __construct()
    {
        $this->setFormulaConversion(true);
    }
}
