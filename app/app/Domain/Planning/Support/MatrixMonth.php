<?php

namespace App\Domain\Planning\Support;

use Carbon\CarbonImmutable;

/** A matrix column: one calendar month. $key = 'Y-m' (indexes the row cells). */
final readonly class MatrixMonth
{
    public string $key;

    public function __construct(public CarbonImmutable $start)
    {
        $this->key = $start->format('Y-m');
    }

    /** Translated label, e.g. "2026 urr." / "oct. 2026" (lang/{eu,es}/plan.php months_short). */
    public function label(): string
    {
        return (string) __('plan.month_label', [
            'month' => __('plan.months_short.'.$this->start->month),
            'year' => $this->start->year,
        ]);
    }

    public function longLabel(): string
    {
        return (string) __('plan.month_label', [
            'month' => __('plan.months.'.$this->start->month),
            'year' => $this->start->year,
        ]);
    }
}
