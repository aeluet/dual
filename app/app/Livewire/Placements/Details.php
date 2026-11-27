<?php

namespace App\Livewire\Placements;

use App\Domain\Placements\Actions\UpdatePlacementDetails;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Livewire\Placements\Concerns\SearchesCompanies;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Datos tab (RF-EXP-02): student, company and placement data. Admin and own tutor edit;
 * the student only reads. Fields that came from the Excel carry a "dato importado" mark.
 * Modality only for the admin (§3); the student's email needs updateStudentEmail.
 * Only the admin moves the file to another company (changeCompany); the company name and
 * territory need Company::update, which a tutor only has if no other tutor uses it (ADR-0017).
 */
class Details extends Component
{
    use SearchesCompanies;

    #[Locked]
    public Placement $placement;

    public bool $editing = false;

    /** @var array<string, string|null> */
    public array $student = [];

    /** @var array<string, string|null> */
    public array $file = [];

    /** @var array<string, string|null> */
    public array $company = [];

    public function mount(): void
    {
        $this->authorize('view', $this->placement);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function edit(): void
    {
        $this->authorize('update', $this->placement);
        $p = $this->placement->fresh(['student', 'company']) ?? $this->placement;
        $this->placement = $p;

        $this->student = [
            'first_name' => $p->student->first_name,
            'last_name_1' => $p->student->last_name_1,
            'last_name_2' => $p->student->last_name_2,
            'sex' => $p->student->sex,
            'email' => $p->student->email,
        ];
        $this->file = [
            'company_id' => $p->company_id !== null ? (string) $p->company_id : null,
            'modality' => $p->modality->value,
            'contract_type' => $p->contract_type?->value,
            'starts_on' => $p->starts_on?->toDateString(),
            'ends_on' => $p->ends_on?->toDateString(),
            'withdrawn_on' => $p->withdrawn_on?->toDateString(),
            'withdrawal_reason' => $p->withdrawal_reason,
        ];
        $this->company = ['name' => $p->company?->name, 'territory' => $p->company?->territory];
        $this->companySearch = '';
        $this->resetValidation();
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->resetValidation();
    }

    private function canChangeCompany(): bool
    {
        return $this->user()->can('changeCompany', $this->placement);
    }

    private function canUpdateCompany(): bool
    {
        $company = $this->canChangeCompany() && filled($this->file['company_id'] ?? null)
            ? Company::query()->find((int) $this->file['company_id'])
            : $this->placement->loadMissing('company')->company;

        return $company !== null && $this->user()->can('update', $company);
    }

    public function selectCompany(int $companyId): void
    {
        $this->authorize('changeCompany', $this->placement);
        $company = Company::query()->findOrFail($companyId);
        $this->file['company_id'] = (string) $company->id;
        $this->company = ['name' => $company->name, 'territory' => $company->territory];
        $this->companySearch = '';
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $companyRules = $this->canUpdateCompany() ? [
            'company.name' => ['required', 'string', 'max:255'],
            'company.territory' => ['nullable', 'string', 'max:255'],
        ] : [];

        return $companyRules + [
            'student.first_name' => ['required', 'string', 'max:255'],
            'student.last_name_1' => ['required', 'string', 'max:255'],
            'student.last_name_2' => ['nullable', 'string', 'max:255'],
            'student.sex' => ['nullable', Rule::in(['M', 'H', 'X'])],
            'student.email' => ['nullable', 'email', 'max:255'],
            'file.company_id' => [$this->canChangeCompany() ? 'required' : 'nullable', 'integer', Rule::exists('companies', 'id')],
            'file.modality' => ['required', Rule::enum(Modality::class)],
            'file.contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'file.starts_on' => ['required', 'date'],
            'file.ends_on' => ['required', 'date', 'after_or_equal:file.starts_on'],
            'file.withdrawn_on' => ['nullable', 'date'],
            'file.withdrawal_reason' => ['nullable', 'required_with:file.withdrawn_on', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attributes = [];
        foreach (['student' => ['first_name', 'last_name_1', 'last_name_2', 'sex', 'email'],
            'file' => ['company_id', 'modality', 'contract_type', 'starts_on', 'ends_on', 'withdrawn_on', 'withdrawal_reason'],
            'company' => ['name', 'territory']] as $group => $fields) {
            foreach ($fields as $field) {
                $attributes[$group.'.'.$field] = (string) __('placement_file.fields.'.$group.'.'.$field);
            }
        }

        return $attributes;
    }

    public function save(UpdatePlacementDetails $update): void
    {
        $this->authorize('update', $this->placement);
        $this->validate();

        $student = $this->student;
        if (! $this->user()->can('updateStudentEmail', $this->placement)) {
            unset($student['email']);
        }

        $file = $this->file;
        if (! $this->user()->can('updateModality', $this->placement)) {
            unset($file['modality']);
        }
        if (! $this->canChangeCompany()) {
            unset($file['company_id']);
        }
        $file['contract_type'] = filled($file['contract_type'] ?? null) ? $file['contract_type'] : null;
        $company = $this->canUpdateCompany() ? $this->company : [];

        $this->placement = $update($this->placement, $student, $file, $company);
        $this->editing = false;

        $this->dispatch('placement-updated');
        $this->dispatch('student-email-updated');
        $this->dispatch('announce', message: __('placement_file.saved'), level: 'success');
    }

    public function render(): View
    {
        $this->authorize('view', $this->placement);
        $this->placement->loadMissing(['student', 'company', 'cycle', 'academicYear', 'periods']);

        return view('livewire.placements.details', [
            'canEdit' => $this->user()->can('update', $this->placement),
            'canModality' => $this->user()->can('updateModality', $this->placement),
            'canEmail' => $this->user()->can('updateStudentEmail', $this->placement),
            'canChangeCompany' => $this->canChangeCompany(),
            'canUpdateCompany' => $this->editing && $this->canUpdateCompany(),
            'companyResults' => $this->editing && $this->canChangeCompany() ? $this->companyResults() : collect(),
        ]);
    }
}
