<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlacementPeriod>
 */
class PlacementPeriodFactory extends Factory
{
    protected $model = PlacementPeriod::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'call_no' => 1,
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-22',
            'days' => 80,
            'weekdays' => ['L', 'M', 'X', 'J', 'V'],
            'slot1_start' => '08:00',
            'slot1_end' => '14:00',
            'rotating_shifts' => false,
            'hours_per_day' => '6.00',
            'total_hours' => 480,
        ];
    }
}
