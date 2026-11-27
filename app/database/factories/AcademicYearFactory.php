<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        return self::attributesFor(fake()->unique()->numberBetween(2000, 2099));
    }

    public function forYear(int $startYear): static
    {
        return $this->state(fn () => self::attributesFor($startYear));
    }

    /**
     * @return array<string, mixed>
     */
    public static function attributesFor(int $startYear): array
    {
        return [
            'code' => AcademicYear::codeFor($startYear),
            'start_year' => $startYear,
            'starts_on' => CarbonImmutable::create($startYear, 9, 1),
            'ends_on' => CarbonImmutable::create($startYear + 1, 6, 30),
        ];
    }

    /** The current academic year, created once and reused. */
    public static function current(): AcademicYear
    {
        $startYear = AcademicYear::startYearFor(CarbonImmutable::today());

        return AcademicYear::query()->firstOrCreate(['start_year' => $startYear], self::attributesFor($startYear));
    }
}
