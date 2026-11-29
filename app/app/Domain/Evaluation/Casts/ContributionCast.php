<?php

namespace App\Domain\Evaluation\Casts;

use App\Domain\Evaluation\Support\Contribution;
use App\Domain\Evaluation\Support\GradingRules;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * DECIMAL(4,2) ↔ Contribution. The number of decimals shown follows the C-11 mode in force
 * (GradingRules), so the column never has to change when the centre decides.
 *
 * @implements CastsAttributes<Contribution|null, mixed>
 */
final class ContributionCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Contribution
    {
        if ($value === null || $value === '' || ! is_scalar($value)) {
            return null;
        }

        if (preg_match('/^(\d+)(?:\.(\d{0,2})\d*)?$/', trim((string) $value), $m) !== 1) {
            throw new InvalidArgumentException("{$key} is not a contribution: {$value}");
        }
        $hundredths = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        $decimals = GradingRules::fromConfig()->contributionMode->decimals();

        // A value saved in two-decimal mode and read in truncate mode is truncated, never rounded.
        return new Contribution($decimals === 1 ? intdiv($hundredths, 10) * 10 : $hundredths, $decimals);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! $value instanceof Contribution) {
            throw new InvalidArgumentException("{$key} must be a Contribution computed by GradeCalculator.");
        }

        return $value->toStorageString();
    }
}
