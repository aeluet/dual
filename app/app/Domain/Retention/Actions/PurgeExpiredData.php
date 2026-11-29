<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Models\Student;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Throwable;

/**
 * RF-RET-02 (ADR-0021): physical deletion of a placement whose retention has expired, each one in
 * its OWN transaction, in an order that respects every foreign key:
 *
 *   audit entries → evaluation (+ grades) → follow-ups (+ degrees) → tasks → reflections →
 *   plan (+ modules, IE, activities) → documents → periods → tutor/instructor history →
 *   invitations → import_rows → placement → student + their account (when no placement is left) →
 *   instructors left without placements (RF-RET-05/P-5) → natural-person company pseudonymised (C-7).
 *
 * Companies are NEVER deleted (RF-RET-04). Query-builder deletes: no model events, so no new
 * audit rows are written about the deleted data. Files of the private disk are deleted AFTER the
 * commit (a rollback never loses a file whose row survives). inventory() counts the same things
 * without touching anything (dry-run). Calling it again on purged data is a no-op (idempotent).
 *
 * The caller (dual:purge) decides WHETHER to run: flag, dry-run, first-run confirmation.
 */
final class PurgeExpiredData
{
    /** Models whose audit rows (activity_log.subject) belong to the placement. */
    private const CHILD_SUBJECTS = [
        PlacementTutor::class, PlacementInstructor::class, Document::class, FollowUp::class,
        IndividualPlan::class, Evaluation::class, StudentReflection::class, Task::class,
    ];

    public function __construct(
        private readonly PurgeCandidates $candidates,
        private readonly PseudonymiseCompany $pseudonymise,
    ) {}

    /**
     * Purges every eligible placement. One failure does not stop the others.
     *
     * @return array{purged: int, failed: int, counts: array<string, int>}
     */
    public function __invoke(CarbonImmutable $today): array
    {
        $totals = [];
        $purged = 0;
        $failed = 0;
        foreach (($this->candidates)($today)->orderBy('id')->pluck('id') as $placementId) {
            try {
                $counts = $this->purgePlacement((int) $placementId);
            } catch (Throwable $e) {
                $failed++;
                SecurityLog::event('purge_placement_failed', ['placement_id' => (int) $placementId, 'error' => $e::class]);

                continue;
            }
            if ($counts === null) {
                continue;
            }
            $purged++;
            foreach ($counts as $key => $n) {
                $totals[$key] = ($totals[$key] ?? 0) + $n;
            }
            SecurityLog::event('purge_placement', ['placement_id' => (int) $placementId] + $counts);
        }

        $imports = $this->purgeStaleImports($today);
        if ($imports > 0) {
            $totals['import_runs'] = $imports;
        }

        return ['purged' => $purged, 'failed' => $failed, 'counts' => $totals];
    }

    /**
     * Deletes one placement and everything that hangs from it. Null when it no longer exists.
     *
     * @return array<string, int>|null
     */
    public function purgePlacement(int $placementId): ?array
    {
        /** @var list<array{0: string, 1: string}> $files */
        $files = [];

        $counts = DB::transaction(function () use ($placementId, &$files): ?array {
            $placement = Placement::query()->lockForUpdate()->find($placementId);
            if ($placement === null) {
                return null;
            }

            $scope = $this->scope($placement);
            $counts = $this->count($scope, $placement);
            $files = $scope['files'];

            $this->audit($scope, $placement->id)->delete();

            $evaluationIds = $scope['evaluation_ids'];
            EvaluationModuleGrade::query()->whereIn('evaluation_id', $evaluationIds)->delete();
            EvaluationCompetencyGrade::query()->whereIn('evaluation_id', $evaluationIds)->delete();
            Evaluation::query()->whereKey($evaluationIds)->delete();

            FollowUpOutcome::query()->whereIn('follow_up_id', $scope['follow_up_ids'])->delete();
            FollowUp::query()->whereKey($scope['follow_up_ids'])->delete();
            Task::query()->where('placement_id', $placement->id)->delete();
            StudentReflection::query()->where('placement_id', $placement->id)->delete();

            PlanActivity::query()->whereIn('plan_outcome_id', $scope['plan_outcome_ids'])->delete();
            PlanOutcome::query()->whereKey($scope['plan_outcome_ids'])->delete();
            PlanModule::query()->whereKey($scope['plan_module_ids'])->delete();
            IndividualPlan::query()->whereKey($scope['plan_ids'])->delete();

            Document::query()->where('placement_id', $placement->id)->delete();
            PlacementPeriod::query()->where('placement_id', $placement->id)->delete();
            PlacementTutor::query()->where('placement_id', $placement->id)->delete();
            PlacementInstructor::query()->where('placement_id', $placement->id)->delete();
            Invitation::query()->where('placement_id', $placement->id)->delete();
            $this->importRows($placement)->delete();
            Placement::query()->whereKey($placement->id)->delete();

            if ($scope['student_deleted']) {
                $this->deleteStudent($placement->student_id, $scope['user_id']);
            }

            $counts['instructors'] = $this->deleteOrphanInstructors($scope['instructor_ids']);

            $company = $placement->company_id !== null ? Company::query()->find($placement->company_id) : null;
            $counts['companies_pseudonymised'] = $company !== null && ($this->pseudonymise)($company) ? 1 : 0;

            return $counts;
        });

        foreach ($files as [$disk, $path]) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (Throwable $e) {
                SecurityLog::event('purge_file_delete_failed', ['placement_id' => $placementId, 'disk' => $disk, 'error' => $e::class]);
            }
        }

        return $counts;
    }

    /**
     * Dry-run: what purgePlacement() would delete, without touching anything. Students, accounts,
     * instructors and companies are estimated for this placement alone.
     *
     * @return array<string, int>
     */
    public function inventory(Placement $placement): array
    {
        $scope = $this->scope($placement);
        $counts = $this->count($scope, $placement);

        $counts['instructors'] = 0;
        if (self::deletesInstructors()) {
            foreach ($scope['instructor_ids'] as $instructorId) {
                $elsewhere = PlacementInstructor::query()->where('instructor_id', $instructorId)->where('placement_id', '!=', $placement->id)->exists()
                    || FollowUp::query()->where('instructor_id', $instructorId)->where('placement_id', '!=', $placement->id)->exists()
                    || Evaluation::query()->where('instructor_id', $instructorId)->where('placement_id', '!=', $placement->id)->exists();
                $counts['instructors'] += $elsewhere ? 0 : 1;
            }
        }

        $company = $placement->company_id !== null ? Company::query()->find($placement->company_id) : null;
        $counts['companies_pseudonymised'] = PseudonymiseCompany::enabled() && $company !== null && $company->is_natural_person
            && $company->pseudonymised_at === null
            && ! $company->placements()->where('id', '!=', $placement->id)->exists() ? 1 : 0;

        return $counts;
    }

    /**
     * spec §7 / SEC-25: student import runs (rows hold DNIs) older than import_runs_months are
     * deleted with their rows and their stored file. Catalogue imports hold no personal data.
     */
    public function purgeStaleImports(CarbonImmutable $today, bool $dryRun = false): int
    {
        $months = (int) config('dual.retention.import_runs_months', 36);
        $runs = ImportRun::query()
            ->whereIn('kind', [ImportKind::Placements->value, ImportKind::Calendar->value])
            ->where('created_at', '<', $today->subMonthsNoOverflow($months)->startOfDay())
            ->get();
        if ($dryRun) {
            return $runs->count();
        }

        $disk = (string) config('dual.imports.disk', 'imports');
        foreach ($runs as $run) {
            DB::transaction(function () use ($run): void {
                ImportRow::query()->where('import_run_id', $run->id)->delete();
                ImportRun::query()->whereKey($run->id)->delete();
            });
            if ($run->stored_path !== null) {
                Storage::disk($disk)->delete($run->stored_path);
            }
        }

        return $runs->count();
    }

    public static function deletesInstructors(): bool
    {
        return config('dual.retention.instructors', 'delete') === 'delete';
    }

    /**
     * @return array{
     *     evaluation_ids: list<int>, follow_up_ids: list<int>, plan_ids: list<int>, plan_module_ids: list<int>,
     *     plan_outcome_ids: list<int>, subjects: array<class-string, list<int>>, files: list<array{0: string, 1: string}>,
     *     instructor_ids: list<int>, student_deleted: bool, user_id: int|null
     * }
     */
    private function scope(Placement $placement): array
    {
        $id = $placement->id;
        $planIds = self::ids(IndividualPlan::query()->where('placement_id', $id));
        $planModuleIds = self::ids(PlanModule::query()->whereIn('plan_id', $planIds));

        $subjects = [Placement::class => [$id]];
        foreach (self::CHILD_SUBJECTS as $class) {
            $subjects[$class] = self::ids($class::query()->where('placement_id', $id));
        }

        $instructorIds = array_values(array_unique(array_merge(
            PlacementInstructor::query()->where('placement_id', $id)->pluck('instructor_id')->map(fn ($v): int => (int) $v)->all(),
            FollowUp::query()->where('placement_id', $id)->whereNotNull('instructor_id')->pluck('instructor_id')->map(fn ($v): int => (int) $v)->all(),
            Evaluation::query()->where('placement_id', $id)->whereNotNull('instructor_id')->pluck('instructor_id')->map(fn ($v): int => (int) $v)->all(),
        )));

        $studentDeleted = ! Placement::query()->where('student_id', $placement->student_id)->where('id', '!=', $id)->exists();
        $userId = $studentDeleted ? Student::query()->whereKey($placement->student_id)->value('user_id') : null;
        if ($studentDeleted) {
            $subjects[Student::class] = [$placement->student_id];
        }

        $files = Document::query()->where('placement_id', $id)->get(['disk', 'path'])
            ->map(fn (Document $d): array => [$d->disk, $d->path])->all();

        return [
            'evaluation_ids' => $subjects[Evaluation::class],
            'follow_up_ids' => $subjects[FollowUp::class],
            'plan_ids' => $planIds,
            'plan_module_ids' => $planModuleIds,
            'plan_outcome_ids' => self::ids(PlanOutcome::query()->whereIn('plan_module_id', $planModuleIds)),
            'subjects' => $subjects,
            'files' => array_values($files),
            'instructor_ids' => $instructorIds,
            'student_deleted' => $studentDeleted,
            'user_id' => $userId !== null && self::isStudentOnly((int) $userId) ? (int) $userId : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, int>
     */
    private function count(array $scope, Placement $placement): array
    {
        $id = $placement->id;

        return [
            'placements' => 1,
            'periods' => PlacementPeriod::query()->where('placement_id', $id)->count(),
            'plans' => count($scope['plan_ids']),
            'plan_activities' => PlanActivity::query()->whereIn('plan_outcome_id', $scope['plan_outcome_ids'])->count(),
            'follow_ups' => count($scope['follow_up_ids']),
            'reflections' => StudentReflection::query()->where('placement_id', $id)->count(),
            'evaluations' => count($scope['evaluation_ids']),
            'documents' => count($scope['files']),
            'tasks' => Task::query()->where('placement_id', $id)->count(),
            'invitations' => Invitation::query()->where('placement_id', $id)->count(),
            'import_rows' => $this->importRows($placement)->count(),
            'students' => $scope['student_deleted'] ? 1 : 0,
            'users' => $scope['user_id'] !== null ? 1 : 0,
            'activity_log' => $this->audit($scope, $id)->count(),
        ];
    }

    /**
     * Audit rows of the placement: about it or its children, carrying its id in the properties,
     * about the student (when deleted) or caused by their account (when deleted).
     *
     * @param  array<string, mixed>  $scope
     * @return Builder<Activity>
     */
    private function audit(array $scope, int $placementId): Builder
    {
        /** @var array<class-string, list<int>> $subjects */
        $subjects = $scope['subjects'];
        $userId = $scope['user_id'];

        return Activity::query()->where(function (Builder $q) use ($subjects, $placementId, $userId): void {
            foreach ($subjects as $class => $ids) {
                if ($ids !== []) {
                    $q->orWhere(fn (Builder $w) => $w->where('subject_type', $class)->whereIn('subject_id', $ids));
                }
            }
            $q->orWhere('properties->placement_id', $placementId);
            if ($userId !== null) {
                $q->orWhere(fn (Builder $w) => $w->where('causer_type', User::class)->where('causer_id', $userId));
            }
        });
    }

    /** @return Builder<ImportRow> */
    private function importRows(Placement $placement): Builder
    {
        return ImportRow::query()->where('target_type', Placement::class)->where('target_id', $placement->id);
    }

    private function deleteStudent(int $studentId, ?int $userId): void
    {
        Student::query()->whereKey($studentId)->delete();
        if ($userId === null) {
            return;
        }

        $email = User::query()->whereKey($userId)->value('email');
        Invitation::query()->where('user_id', $userId)->delete();
        DB::table('sessions')->where('user_id', $userId)->delete();
        if (is_string($email)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        }
        DB::table((string) config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where('model_type', User::class)->where('model_id', $userId)->delete();
        DB::table((string) config('permission.table_names.model_has_permissions', 'model_has_permissions'))
            ->where('model_type', User::class)->where('model_id', $userId)->delete();
        User::query()->whereKey($userId)->delete();
    }

    /** @param list<int> $instructorIds */
    private function deleteOrphanInstructors(array $instructorIds): int
    {
        if (! self::deletesInstructors() || $instructorIds === []) {
            return 0;
        }

        $orphans = self::ids(Instructor::query()->whereKey($instructorIds)
            ->whereNotIn('id', PlacementInstructor::query()->select('instructor_id'))
            ->whereNotIn('id', FollowUp::query()->whereNotNull('instructor_id')->select('instructor_id'))
            ->whereNotIn('id', Evaluation::query()->whereNotNull('instructor_id')->select('instructor_id')));
        if ($orphans === []) {
            return 0;
        }

        Activity::query()->where('subject_type', Instructor::class)->whereIn('subject_id', $orphans)->delete();

        return Instructor::query()->whereKey($orphans)->delete();
    }

    /** Never delete a staff account that also happens to be linked to a student. */
    private static function isStudentOnly(int $userId): bool
    {
        $user = User::query()->find($userId);

        return $user !== null && $user->getRoleNames()->diff([Role::Student->value])->isEmpty();
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return list<int>
     */
    private static function ids(Builder $query): array
    {
        return array_values($query->pluck('id')->map(fn ($v): int => (int) $v)->all());
    }
}
