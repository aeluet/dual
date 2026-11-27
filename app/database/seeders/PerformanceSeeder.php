<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * E5 performance seed (plan §11, RNF-02): 1 000 placements, 50 tutors, 12 cycles, 200 companies
 * in the current academic year. Local/testing only:
 *   php artisan db:seed --class=PerformanceSeeder
 */
class PerformanceSeeder extends Seeder
{
    public const PLACEMENTS = 1000;

    public const TUTORS = 50;

    public function run(): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            throw new RuntimeException('PerformanceSeeder only runs in local or testing.');
        }

        $year = AcademicYearFactory::current();
        $tutors = User::factory()->count(self::TUTORS)->tutor()->create();
        $cycles = Cycle::factory()->count(12)->create();
        $companies = Company::factory()->count(200)->create();
        $students = Student::factory()->count(self::PLACEMENTS)->create();

        Placement::withoutEvents(function () use ($students, $year, $tutors, $cycles, $companies): void {
            foreach ($students as $i => $student) {
                $placement = new Placement([
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                    'cycle_id' => $cycles[$i % $cycles->count()]->id,
                    'company_id' => $companies[$i % $companies->count()]->id,
                    'modality' => $i % 3 === 0 ? 'orokorra' : 'intentsiboa',
                    'contract_type' => $i % 2 === 0 ? 'beka' : 'kontratua',
                    'source' => 'import',
                    'starts_on' => $year->starts_on,
                    'ends_on' => $year->ends_on,
                ]);
                // ~5 % without tutor, the rest spread over the 50 tutors.
                $placement->tutor_id = $i % 20 === 0 ? null : $tutors[$i % $tutors->count()]->id;
                $placement->status = PlacementStatus::InProgress;
                $placement->save();
            }
        });
    }
}
