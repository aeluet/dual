<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Events\StudentEmailChanged;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Shared\Normalizers\PersonName;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * RF-EXP-02: edits the student, placement and company data of a file in one transaction.
 * Only whitelisted keys are applied; the caller (Livewire, after authorize()) decides which
 * groups the user may send (e.g. 'modality' only for admins, 'email' only with updateStudentEmail).
 * Every change is recorded by activitylog (RF-EXP-04). The DNI is never edited here.
 */
final class UpdatePlacementDetails
{
    public const STUDENT_FIELDS = ['first_name', 'last_name_1', 'last_name_2', 'sex', 'email'];

    public const PLACEMENT_FIELDS = ['company_id', 'modality', 'contract_type', 'starts_on', 'ends_on', 'withdrawn_on', 'withdrawal_reason'];

    public const COMPANY_FIELDS = ['name', 'territory'];

    /**
     * @param  array<string, mixed>  $student
     * @param  array<string, mixed>  $placement
     * @param  array<string, mixed>  $company  applied to the placement's (new) company
     */
    public function __invoke(Placement $file, array $student = [], array $placement = [], array $company = []): Placement
    {
        DB::transaction(function () use ($file, $student, $placement, $company): void {
            $file->loadMissing('student');
            $studentModel = $file->student;

            $studentData = Arr::only($student, self::STUDENT_FIELDS);
            foreach (['first_name', 'last_name_1', 'last_name_2'] as $name) {
                if (array_key_exists($name, $studentData)) {
                    $studentData[$name] = filled($studentData[$name]) ? PersonName::clean((string) $studentData[$name]) : null;
                }
            }
            if (array_key_exists('email', $studentData)) {
                $studentData['email'] = filled($studentData['email']) ? mb_strtolower(trim((string) $studentData['email'])) : null;
            }

            $studentModel->fill($studentData);
            $emailChanged = $studentModel->isDirty('email');
            $studentModel->save();

            $placementData = Arr::only($placement, self::PLACEMENT_FIELDS);
            if (array_key_exists('withdrawn_on', $placementData) && blank($placementData['withdrawn_on'])) {
                $placementData['withdrawn_on'] = null;
                $placementData['withdrawal_reason'] = null;
            }
            $file->fill($placementData);
            $file->save();

            $companyData = Arr::only($company, self::COMPANY_FIELDS);
            if ($companyData !== [] && $file->company_id !== null) {
                $companyModel = Company::query()->findOrFail($file->company_id);
                $companyModel->fill($companyData);
                $companyModel->save();
            }

            if ($emailChanged) {
                StudentEmailChanged::dispatch($studentModel);
            }
        });

        return $file->refresh();
    }
}
