<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Exceptions\NotATutor;
use App\Domain\Placements\Exceptions\PlacementAlreadyExists;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\ManualPlacementData;
use App\Domain\Placements\Support\PeriodData;
use App\Domain\Shared\Normalizers\Cif;
use App\Domain\Shared\Normalizers\PersonName;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\DB;

/**
 * Manual placement, usually DUAL Orokorra (RF-ALT-01…04), in one transaction:
 *  - the DNI is looked up through its blind index: an existing student is LINKED, never
 *    duplicated (RF-IMP-07); only their empty fields are filled in;
 *  - "one student, one company" per academic year (§8.2) → PlacementAlreadyExists;
 *  - company: an existing one, or a new one (an existing CIF is reused, RF-ALT-04);
 *  - periods typed by hand with their days/hours computed (RF-ALT-02); without explicit
 *    dates the placement takes the first start and the last end of its periods;
 *  - optional tutor through AssignTutor (history, cycles, notification).
 */
final class CreateManualPlacement
{
    public function __construct(
        private readonly CalculatePeriodHours $calculateHours,
        private readonly AssignTutor $assignTutor,
    ) {}

    public function __invoke(ManualPlacementData $data, User $by): Placement
    {
        $tutor = $data->tutorId !== null ? User::query()->findOrFail($data->tutorId) : null;
        if ($tutor !== null && ! $tutor->isTutor()) {
            throw NotATutor::user($tutor->id);
        }

        $placement = DB::transaction(function () use ($data, $by): Placement {
            $student = $this->student($data);

            $existing = Placement::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $data->academicYearId)
                ->value('id');
            if ($existing !== null) {
                throw new PlacementAlreadyExists((int) $existing);
            }

            [$startsOn, $endsOn] = $this->dates($data);

            $placement = Placement::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $data->academicYearId,
                'cycle_id' => $data->cycleId,
                'company_id' => $this->companyId($data),
                'modality' => $data->modality,
                'contract_type' => $data->contractType,
                'source' => PlacementSource::Manual,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
            ]);

            foreach ($data->periods as $period) {
                $this->createPeriod($placement, $period);
            }

            SecurityLog::event('placement_created_manually', ['placement_id' => $placement->id, 'student_id' => $student->id, 'by' => $by->id]);

            return $placement;
        });

        if ($tutor !== null) {
            ($this->assignTutor)($placement, $tutor, $by);
        }

        return $placement->refresh();
    }

    private function student(ManualPlacementData $data): Student
    {
        $student = Student::findByDni($data->dni);

        if ($student === null) {
            return Student::query()->create([
                'dni' => $data->dni,
                'first_name' => PersonName::clean($data->firstName),
                'last_name_1' => PersonName::clean($data->lastName1),
                'last_name_2' => $data->lastName2 !== null && trim($data->lastName2) !== '' ? PersonName::clean($data->lastName2) : null,
                'sex' => $data->sex,
                'email' => $data->email,
            ]);
        }

        // Linked: keep what is known, fill only the gaps.
        foreach (['last_name_2' => $data->lastName2, 'sex' => $data->sex, 'email' => $data->email] as $field => $value) {
            if (blank($student->{$field}) && filled($value)) {
                $student->{$field} = $value;
            }
        }
        $student->save();

        return $student;
    }

    private function companyId(ManualPlacementData $data): ?int
    {
        if ($data->companyId !== null) {
            return Company::query()->findOrFail($data->companyId)->id;
        }

        if ($data->company === null) {
            return null;
        }

        $company = Company::query()->firstOrCreate(
            ['cif' => Cif::normalize($data->company->cif)],
            ['name' => trim($data->company->name), 'territory' => $data->company->territory],
        );

        return $company->id;
    }

    /** @return array{0: mixed, 1: mixed} */
    private function dates(ManualPlacementData $data): array
    {
        $starts = $data->startsOn;
        $ends = $data->endsOn;

        foreach ($data->periods as $period) {
            if ($data->startsOn === null && ($starts === null || $period->startsOn->lt($starts))) {
                $starts = $period->startsOn;
            }
            if ($data->endsOn === null && ($ends === null || $period->endsOn->gt($ends))) {
                $ends = $period->endsOn;
            }
        }

        return [$starts, $ends];
    }

    private function createPeriod(Placement $placement, PeriodData $period): PlacementPeriod
    {
        $hours = ($this->calculateHours)($period);

        return PlacementPeriod::query()->create([
            'placement_id' => $placement->id,
            'starts_on' => $period->startsOn,
            'ends_on' => $period->endsOn,
            'days' => $hours->days,
            'weekdays' => array_values($period->weekdays),
            'slot1_start' => $period->slot1Start,
            'slot1_end' => $period->slot1End,
            'slot2_start' => $period->slot2Start,
            'slot2_end' => $period->slot2End,
            'rotating_shifts' => $period->rotatingShifts,
            'hours_per_day' => $hours->hoursPerDay,
            'total_hours' => $hours->totalHours,
        ]);
    }
}
