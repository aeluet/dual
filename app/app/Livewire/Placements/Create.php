<?php

namespace App\Livewire\Placements;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Actions\CalculatePeriodHours;
use App\Domain\Placements\Actions\ComputeTutorWorkload;
use App\Domain\Placements\Actions\CreateManualPlacement;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Exceptions\PlacementAlreadyExists;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\CompanyData;
use App\Domain\Placements\Support\ManualPlacementData;
use App\Domain\Placements\Support\ManualPlacementDraft;
use App\Domain\Placements\Support\PeriodData;
use App\Domain\Placements\Support\PeriodHours;
use App\Domain\Shared\Normalizers\Dni;
use App\Domain\Shared\Rules\ValidCif;
use App\Domain\Shared\Rules\ValidDni;
use App\Livewire\Placements\Concerns\SearchesCompanies;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/**
 * Manual placement (DUAL Orokorra, RF-ALT-01…04, UX-03): one form in sections with a
 * server-side encrypted draft saved on every change. Existing DNI → linked, not duplicated.
 * Company look-up by CIF/name fills its data; periods typed by hand with computed hours.
 */
#[Layout('components.layouts.app')]
class Create extends Component
{
    use SearchesCompanies;

    private const DRAFT_FIELDS = ['student', 'training', 'companyId', 'newCompany', 'companyMode', 'dates', 'periods', 'tutorId'];

    /** @var array<string, string|null> */
    public array $student = ['dni' => '', 'first_name' => '', 'last_name_1' => '', 'last_name_2' => '', 'sex' => '', 'email' => ''];

    /** @var array<string, string|null> */
    public array $training = ['cycle_id' => '', 'academic_year_id' => '', 'modality' => 'orokorra', 'contract_type' => ''];

    /** 'existing' | 'new' */
    public string $companyMode = 'existing';

    public string $companyId = '';

    /** @var array<string, string|null> */
    public array $newCompany = ['cif' => '', 'name' => '', 'territory' => ''];

    /** @var array<string, string|null> */
    public array $dates = ['starts_on' => '', 'ends_on' => ''];

    /** @var list<array<string, mixed>> */
    public array $periods = [];

    public string $tutorId = '';

    public bool $draftRestored = false;

    public function mount(): void
    {
        $this->authorize('create', Placement::class);
        $this->training['academic_year_id'] = (string) (AcademicYear::query()->current()->value('id') ?? '');
        $this->periods = [self::emptyPeriod()];

        $draft = ManualPlacementDraft::load($this->userId());
        if ($draft !== null) {
            foreach (self::DRAFT_FIELDS as $field) {
                if (array_key_exists($field, $draft) && gettype($draft[$field]) === gettype($this->{$field})) {
                    $this->{$field} = $draft[$field];
                }
            }
            $this->draftRestored = true;
        }
    }

    /** @return array<string, mixed> */
    private static function emptyPeriod(): array
    {
        return ['starts_on' => '', 'ends_on' => '', 'weekdays' => ['L', 'M', 'X', 'J', 'V'], 'slot1_start' => '', 'slot1_end' => '',
            'slot2_start' => '', 'slot2_end' => '', 'rotating' => false, 'hours_per_day' => ''];
    }

    private function userId(): int
    {
        return (int) auth()->id();
    }

    /** UX-03: every change is kept in the draft. */
    public function updated(string $property): void
    {
        $this->authorize('create', Placement::class);
        $root = explode('.', $property)[0];
        if (in_array($root, self::DRAFT_FIELDS, true)) {
            $this->storeDraft();
        }
        if ($property === 'student.dni') {
            $this->resetErrorBag('student.dni');
        }
    }

    public function saveDraft(): void
    {
        $this->authorize('create', Placement::class);
        $this->storeDraft();
        $this->dispatch('announce', message: __('students.create.draft.saved'), level: 'success');
    }

    public function discardDraft(): void
    {
        $this->authorize('create', Placement::class);
        ManualPlacementDraft::forget($this->userId());
        $this->reset(['student', 'companyMode', 'companyId', 'newCompany', 'dates', 'tutorId', 'draftRestored', 'companySearch']);
        $this->training = ['cycle_id' => '', 'academic_year_id' => (string) (AcademicYear::query()->current()->value('id') ?? ''), 'modality' => 'orokorra', 'contract_type' => ''];
        $this->periods = [self::emptyPeriod()];
        $this->resetValidation();
        $this->dispatch('announce', message: __('students.create.draft.discarded'), level: 'info');
    }

    private function storeDraft(): void
    {
        $data = [];
        foreach (self::DRAFT_FIELDS as $field) {
            $data[$field] = $this->{$field};
        }
        ManualPlacementDraft::save($this->userId(), $data);
    }

    public function addPeriod(): void
    {
        $this->authorize('create', Placement::class);
        if (count($this->periods) < 10) {
            $this->periods[] = self::emptyPeriod();
            $this->storeDraft();
        }
    }

    public function removePeriod(int $index): void
    {
        $this->authorize('create', Placement::class);
        unset($this->periods[$index]);
        $this->periods = array_values($this->periods);
        $this->storeDraft();
    }

    public function selectCompany(int $companyId): void
    {
        $this->authorize('create', Placement::class);
        $this->companyId = (string) Company::query()->findOrFail($companyId)->id;
        $this->companyMode = 'existing';
        $this->companySearch = '';
        $this->storeDraft();
    }

    public function clearCompany(): void
    {
        $this->companyId = '';
        $this->storeDraft();
    }

    /** RF-ALT-04 / RF-IMP-07: a known DNI is linked and its data are not asked again. */
    protected function existingStudent(): ?Student
    {
        $dni = (string) ($this->student['dni'] ?? '');

        return Dni::isValid($dni) ? Student::findByDni($dni) : null;
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $existing = $this->existingStudent();

        $rules = [
            'student.dni' => ['required', 'string', new ValidDni],
            'student.first_name' => [$existing ? 'nullable' : 'required', 'string', 'max:255'],
            'student.last_name_1' => [$existing ? 'nullable' : 'required', 'string', 'max:255'],
            'student.last_name_2' => ['nullable', 'string', 'max:255'],
            'student.sex' => ['nullable', Rule::in(['M', 'H', 'X'])],
            'student.email' => ['nullable', 'email', 'max:255'],
            'training.cycle_id' => ['required', 'integer', Rule::exists('cycles', 'id')],
            'training.academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'training.modality' => ['required', Rule::enum(Modality::class)],
            'training.contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'companyMode' => ['required', Rule::in(['existing', 'new'])],
            'dates.starts_on' => ['nullable', 'date', 'required_without:periods.0.starts_on'],
            'dates.ends_on' => ['nullable', 'date', 'after_or_equal:dates.starts_on', 'required_without:periods.0.ends_on'],
            'periods' => ['array', 'max:10'],
            'periods.*.starts_on' => ['nullable', 'date', 'required_with:periods.*.ends_on'],
            'periods.*.ends_on' => ['nullable', 'date', 'required_with:periods.*.starts_on', 'after_or_equal:periods.*.starts_on'],
            'periods.*.weekdays' => ['array'],
            'periods.*.weekdays.*' => [Rule::in(PlacementPeriod::WEEKDAYS)],
            'periods.*.slot1_start' => ['nullable', 'date_format:H:i'],
            'periods.*.slot1_end' => ['nullable', 'date_format:H:i', 'required_with:periods.*.slot1_start'],
            'periods.*.slot2_start' => ['nullable', 'date_format:H:i'],
            'periods.*.slot2_end' => ['nullable', 'date_format:H:i', 'required_with:periods.*.slot2_start'],
            'periods.*.rotating' => ['boolean'],
            'periods.*.hours_per_day' => ['nullable', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'],
            'tutorId' => ['nullable', 'integer', Rule::in($this->tutorIds())],
        ];

        if ($this->companyMode === 'new') {
            $rules['newCompany.cif'] = ['required', 'string', new ValidCif];
            $rules['newCompany.name'] = ['required', 'string', 'max:255'];
            $rules['newCompany.territory'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['companyId'] = ['required', 'integer', Rule::exists('companies', 'id')];
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attrs = [
            'companyId' => (string) __('students.create.company.existing'),
            'tutorId' => (string) __('tutors.fields.tutor'),
        ];
        foreach (['dni', 'first_name', 'last_name_1', 'last_name_2', 'sex', 'email'] as $f) {
            $attrs['student.'.$f] = (string) __('students.create.fields.'.$f);
        }
        foreach (['cycle_id', 'academic_year_id', 'modality', 'contract_type'] as $f) {
            $attrs['training.'.$f] = (string) __('students.create.fields.'.$f);
        }
        foreach (['cif', 'name', 'territory'] as $f) {
            $attrs['newCompany.'.$f] = (string) __('students.create.company.'.$f);
        }
        $attrs['dates.starts_on'] = (string) __('students.create.fields.starts_on');
        $attrs['dates.ends_on'] = (string) __('students.create.fields.ends_on');
        foreach (array_keys($this->periods) as $i) {
            foreach (['starts_on', 'ends_on', 'slot1_start', 'slot1_end', 'slot2_start', 'slot2_end', 'hours_per_day'] as $f) {
                $attrs['periods.'.$i.'.'.$f] = (string) __('students.create.periods.'.$f).' ('.__('students.create.periods.number', ['n' => $i + 1]).')';
            }
        }

        return $attrs;
    }

    /** @return list<int> */
    private function tutorIds(): array
    {
        return User::query()->role(Role::Tutor->value)->where('active', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function save(CreateManualPlacement $create): mixed
    {
        $this->authorize('create', Placement::class);
        $this->validate();

        $existing = $this->existingStudent();
        $data = new ManualPlacementData(
            dni: (string) $this->student['dni'],
            firstName: $existing !== null ? $existing->first_name : (string) $this->student['first_name'],
            lastName1: $existing !== null ? $existing->last_name_1 : (string) $this->student['last_name_1'],
            lastName2: self::nullable($this->student['last_name_2'] ?? null),
            sex: self::nullable($this->student['sex'] ?? null),
            email: self::nullable($this->student['email'] ?? null) !== null ? mb_strtolower(trim((string) $this->student['email'])) : null,
            cycleId: (int) $this->training['cycle_id'],
            academicYearId: (int) $this->training['academic_year_id'],
            modality: Modality::from((string) $this->training['modality']),
            contractType: filled($this->training['contract_type']) ? ContractType::from((string) $this->training['contract_type']) : null,
            companyId: $this->companyMode === 'existing' ? (int) $this->companyId : null,
            company: $this->companyMode === 'new'
                ? new CompanyData((string) $this->newCompany['cif'], (string) $this->newCompany['name'], self::nullable($this->newCompany['territory'] ?? null))
                : null,
            startsOn: filled($this->dates['starts_on']) ? CarbonImmutable::parse((string) $this->dates['starts_on']) : null,
            endsOn: filled($this->dates['ends_on']) ? CarbonImmutable::parse((string) $this->dates['ends_on']) : null,
            periods: $this->periodData(),
            tutorId: filled($this->tutorId) ? (int) $this->tutorId : null,
        );

        /** @var User $admin */
        $admin = auth()->user();

        try {
            $placement = $create($data, $admin);
        } catch (PlacementAlreadyExists $e) {
            $this->addError('student.dni', (string) __('students.create.already_exists'));

            return null;
        }

        ManualPlacementDraft::forget($this->userId());
        session()->flash('status', $existing !== null ? 'students.create.created_linked' : 'students.create.created');

        return $this->redirectRoute('placements.show', $placement);
    }

    private static function nullable(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /** @return list<PeriodData> */
    private function periodData(): array
    {
        $periods = [];
        foreach ($this->periods as $row) {
            $data = $this->toPeriod($row);
            if ($data !== null) {
                $periods[] = $data;
            }
        }

        return $periods;
    }

    /** @param  array<string, mixed>  $row */
    private function toPeriod(array $row): ?PeriodData
    {
        if (blank($row['starts_on'] ?? null) || blank($row['ends_on'] ?? null)) {
            return null;
        }

        try {
            return new PeriodData(
                startsOn: CarbonImmutable::parse((string) $row['starts_on']),
                endsOn: CarbonImmutable::parse((string) $row['ends_on']),
                weekdays: array_values(array_intersect((array) ($row['weekdays'] ?? []), PlacementPeriod::WEEKDAYS)),
                slot1Start: self::nullable($row['slot1_start'] ?? null),
                slot1End: self::nullable($row['slot1_end'] ?? null),
                slot2Start: self::nullable($row['slot2_start'] ?? null),
                slot2End: self::nullable($row['slot2_end'] ?? null),
                rotatingShifts: (bool) ($row['rotating'] ?? false),
                hoursPerDay: self::nullable($row['hours_per_day'] ?? null),
            );
        } catch (Throwable) {
            return null;
        }
    }

    public function render(CalculatePeriodHours $calculate, ComputeTutorWorkload $workload): View
    {
        $this->authorize('create', Placement::class);

        /** @var array<int, PeriodHours|null> $hours */
        $hours = [];
        foreach ($this->periods as $i => $row) {
            $period = $this->toPeriod($row);
            $hours[$i] = $period !== null ? $calculate($period) : null;
        }

        $existing = $this->existingStudent();
        $alreadyThisYear = $existing !== null && filled($this->training['academic_year_id'])
            && $existing->placements()->where('academic_year_id', (int) $this->training['academic_year_id'])->exists();

        $loads = $workload();
        $tutorOptions = [];
        foreach (User::query()->role(Role::Tutor->value)->where('active', true)->orderBy('name')->get(['id', 'name']) as $tutor) {
            $tutorOptions[$tutor->id] = (string) trans_choice('tutors.workload.option', $loads[$tutor->id] ?? 0, ['name' => $tutor->name, 'count' => $loads[$tutor->id] ?? 0]);
        }

        return view('livewire.placements.create', [
            'hours' => $hours,
            'totalHours' => array_sum(array_map(fn (?PeriodHours $h): int => $h === null ? 0 : (int) $h->totalHours, $hours)),
            'existing' => $existing,
            'alreadyThisYear' => $alreadyThisYear,
            'selectedCompany' => filled($this->companyId) ? Company::query()->find((int) $this->companyId) : null,
            'companyResults' => $this->companyMode === 'existing' && blank($this->companyId) ? $this->companyResults() : collect(),
            'cycles' => Cycle::query()->where('active', true)->orderBy('code')->get(['id', 'code', 'name_eu'])
                ->mapWithKeys(fn (Cycle $c) => [$c->id => $c->code.' · '.$c->name_eu])->all(),
            'years' => AcademicYear::query()->orderByDesc('start_year')->pluck('code', 'id')->all(),
            'tutorOptions' => $tutorOptions,
        ])->title((string) __('students.create.title'));
    }
}
