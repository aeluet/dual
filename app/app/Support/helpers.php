<?php

use App\Support\Formatting\Format;
use Carbon\CarbonInterface;

if (! function_exists('format_date')) {
    function format_date(?CarbonInterface $date): string
    {
        return Format::date($date);
    }
}

if (! function_exists('format_datetime')) {
    function format_datetime(?CarbonInterface $date): string
    {
        return Format::datetime($date);
    }
}

if (! function_exists('format_decimal')) {
    function format_decimal(int|float|string|null $value, int $decimals = 1): string
    {
        return Format::decimal($value, $decimals);
    }
}
