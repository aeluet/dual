<?php

namespace App\Support\Ui;

/**
 * Visual variants of <x-status-chip>. Red and green are reserved for bad/good (spec §11.1).
 */
enum ChipVariant: string
{
    case Bad = 'bad';
    case Warn = 'warn';
    case Good = 'good';
    case Navy = 'navy';
    case Muted = 'muted';
}
