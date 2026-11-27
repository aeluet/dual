<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Placement>
 */
class PlacementFactory extends Factory
{
    protected $model = Placement::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_year_id' => fn () => AcademicYearFactory::current()->id,
            'cycle_id' => Cycle::factory(),
            'company_id' => Company::factory(),
            'modality' => Modality::Intentsiboa,
            'contract_type' => ContractType::Beka,
            'source' => PlacementSource::Import,
            'starts_on' => fn () => AcademicYearFactory::current()->starts_on,
            'ends_on' => fn () => AcademicYearFactory::current()->ends_on,
        ];
    }

    /** Sets the current tutor column only. Real assignments go through AssignTutor (E6). */
    public function tutoredBy(User $tutor): static
    {
        return $this->state(fn () => ['tutor_id' => $tutor->id]);
    }

    public function forStudentUser(User $user): static
    {
        return $this->state(fn () => ['student_id' => Student::factory()->state(['user_id' => $user->id])]);
    }

    public function manual(): static
    {
        return $this->state(fn () => ['source' => PlacementSource::Manual, 'modality' => Modality::Orokorra]);
    }
}
