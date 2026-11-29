<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Domain\Retention\Models\ReportArchive;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ReportArchive>
 */
class ReportArchiveFactory extends Factory
{
    protected $model = ReportArchive::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => fn () => AcademicYearFactory::current()->id,
            'cycle_id' => Cycle::factory(),
            'status' => ReportArchiveStatus::Pending,
        ];
    }

    /** A ready archive; the caller puts a file at its path on the (fake) archives disk if needed. */
    public function ready(?string $path = null): static
    {
        return $this->state(fn () => [
            'status' => ReportArchiveStatus::Ready,
            'disk' => 'archives',
            'path' => $path ?? Str::uuid()->toString().'.zip',
            'size' => 10,
            'placements_count' => 1,
            'expires_at' => now()->addHours(72),
        ]);
    }
}
