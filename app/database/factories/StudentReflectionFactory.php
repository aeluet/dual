<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentReflection>
 */
class StudentReflectionFactory extends Factory
{
    protected $model = StudentReflection::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'month' => CarbonImmutable::now()->format('Y-m'),
            'answers' => [
                'done' => 'Datu-baseen kontsultak egin ditut.',
                'learned' => 'SQL indizeak ulertu ditut.',
                'difficulties' => 'Ordutegia moldatzea.',
            ],
            'rating' => 4,
            'wants_meeting' => false,
        ];
    }

    public function submitted(?CarbonImmutable $at = null): static
    {
        return $this->afterMaking(function (StudentReflection $reflection) use ($at): void {
            $reflection->submitted_at = $at ?? CarbonImmutable::now();
        });
    }
}
