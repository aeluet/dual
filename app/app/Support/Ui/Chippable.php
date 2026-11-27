<?php

namespace App\Support\Ui;

/**
 * Anything rendered by <x-status-chip :status="..."/>: always icon + text + colour (UX-06, C-3).
 */
interface Chippable
{
    public function chipLabel(): string;

    public function chipVariant(): ChipVariant;

    /** Icon name understood by <x-icon>. */
    public function chipIcon(): string;
}
