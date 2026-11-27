<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\AcademicYear;
use Carbon\CarbonImmutable;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Seeder;

/** Current academic year (1 Sept – 30 June). */
class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        $startYear = AcademicYear::startYearFor(CarbonImmutable::today());

        AcademicYear::query()->firstOrCreate(
            ['start_year' => $startYear],
            AcademicYearFactory::attributesFor($startYear),
        );
    }
}
