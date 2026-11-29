<?php

namespace App\Domain\Evaluation\Casts;

use App\Domain\Shared\ValueObjects\Grade;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * DECIMAL(3,1) ↔ Grade (integer tenths). The only place where a grade meets its SQL type
 * (plan §4.2). Reads the column as text ("7.8"), never as a float.
 *
 * @implements CastsAttributes<Grade|null, mixed>
 */
final class GradeCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Grade
    {
        if ($value === null || $value === '') {
            return null;
        }

        // MySQL returns "7.8"; SQLite (NUMERIC affinity) may return 7.8 or 10: their string forms are exact.
        return Grade::fromDecimal(is_scalar($value) ? (string) $value : '');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof Grade) {
            return $value->toDecimalString();
        }
        if (is_string($value) || is_int($value)) {
            return Grade::fromDecimal($value)->toDecimalString();
        }

        throw new InvalidArgumentException("{$key} must be a Grade, a decimal string or an int.");
    }
}
