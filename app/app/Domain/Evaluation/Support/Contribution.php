<?php

namespace App\Domain\Evaluation\Support;

use App\Support\Formatting\Format;
use InvalidArgumentException;

/**
 * Contribution of the company grade to the module final grade (0–2,50), as integer
 * hundredths plus the number of decimals that C-11 keeps (1 → 1,90 shown "1,9"; 2 → "1,95").
 * Stored in evaluation_module_grades.module_contribution DECIMAL(4,2) by ContributionCast.
 */
final readonly class Contribution
{
    public function __construct(public int $hundredths, public int $decimals)
    {
        if ($hundredths < 0 || $hundredths > 1000) {
            throw new InvalidArgumentException("Contribution out of range: {$hundredths}.");
        }
        if ($decimals !== 1 && $decimals !== 2) {
            throw new InvalidArgumentException('A contribution keeps 1 or 2 decimals.');
        }
        if ($decimals === 1 && $hundredths % 10 !== 0) {
            throw new InvalidArgumentException('A one-decimal contribution cannot carry hundredths.');
        }
    }

    /** "1.9" (one decimal) or "1.95" (two decimals). */
    public function toDecimalString(): string
    {
        $fraction = str_pad((string) ($this->hundredths % 100), 2, '0', STR_PAD_LEFT);

        return intdiv($this->hundredths, 100).'.'.substr($fraction, 0, $this->decimals);
    }

    /** Value for the DECIMAL(4,2) column: "1.90", "1.95". */
    public function toStorageString(): string
    {
        return intdiv($this->hundredths, 100).'.'.str_pad((string) ($this->hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Locale display (UX-13): "1,9" / "1,95". */
    public function format(): string
    {
        return Format::scaled($this->decimals === 1 ? intdiv($this->hundredths, 10) : $this->hundredths, $this->decimals);
    }
}
