<?php

namespace App\Domain\Shared\ValueObjects;

use App\Support\Formatting\Format;
use InvalidArgumentException;

/**
 * A 0–10 grade with one decimal, held as integer tenths (plan §4.2, spec §8.4): 7,8 → 78.
 *
 * It never goes through a float: text is parsed digit by digit and extra decimals are
 * truncated ("6.99" → 69). The DECIMAL(3,1) conversion happens only in GradeCast.
 */
final readonly class Grade
{
    public const MIN = 0;

    public const MAX = 100;

    private function __construct(public int $tenths) {}

    public static function fromTenths(int $tenths): self
    {
        if ($tenths < self::MIN || $tenths > self::MAX) {
            throw new InvalidArgumentException("A grade must be between 0 and 10 (got {$tenths} tenths).");
        }

        return new self($tenths);
    }

    /**
     * "7.8", "7,8", "6.99" (→ 6,9), "10", 7. Anything else (empty, signs, exponents) is rejected.
     */
    public static function fromDecimal(string|int $value): self
    {
        if (is_int($value)) {
            return self::fromTenths($value * 10);
        }

        $text = str_replace(',', '.', trim($value));
        if (preg_match('/^(\d{0,2})(?:\.(\d*))?$/', $text, $m) !== 1 || ($m[1] === '' && ($m[2] ?? '') === '')) {
            throw new InvalidArgumentException('Not a grade: '.$value);
        }

        $whole = (int) ($m[1] === '' ? '0' : $m[1]);
        $decimals = $m[2] ?? '';
        $tenth = $decimals === '' ? 0 : (int) $decimals[0];

        // 10 is the top: "10.0" / "10.00" are fine, "10.01" is not.
        if ($whole === 10 && trim($decimals, '0') !== '') {
            throw new InvalidArgumentException('Not a grade: '.$value);
        }

        return self::fromTenths($whole * 10 + $tenth);
    }

    /** Value for a DECIMAL(3,1) column: "7.8", "10.0". */
    public function toDecimalString(): string
    {
        return intdiv($this->tenths, 10).'.'.($this->tenths % 10);
    }

    /** Locale display (UX-13): "7,8". */
    public function format(): string
    {
        return Format::tenths($this->tenths);
    }

    /** Integer part, e.g. to pick the descriptor band of a competency. */
    public function whole(): int
    {
        return intdiv($this->tenths, 10);
    }

    public function equals(self $other): bool
    {
        return $this->tenths === $other->tenths;
    }
}
