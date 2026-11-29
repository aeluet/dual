<?php

namespace Tests\Support;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Actions\CompleteEvaluation;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Reflections\Models\StudentReflection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * E15 test helpers: a placement with EVERYTHING a purge must remove (period, plan, closed
 * follow-up with degrees, reflections, completed evaluation, documents with files, tasks,
 * invitation, student account, import row, audit entries), and a way to make it expire.
 * Needs Storage::fake('documents').
 */
final class Retaining
{
    /** @return array{0: User, 1: Placement, 2: User} tutor, placement, student account */
    public static function fullPlacement(): array
    {
        [$tutor, $placement] = Evaluating::setup();
        $outcomes = Planning::outcomes($placement->plan()->firstOrFail());
        Planning::closeFollowUp($placement, $tutor, 1, '2026-10-15', [$outcomes[0]->id => 4]);
        app(CompleteEvaluation::class)(Evaluating::fill(Evaluating::start($placement, $tutor)), $tutor);

        PlacementPeriod::factory()->create(['placement_id' => $placement->id]);
        StudentReflection::factory()->create(['placement_id' => $placement->id, 'month' => '2026-10', 'answers' => ['done' => 'Hausnarketa sekretua']]);

        $account = User::factory()->create(['email' => 'ikaslea-purge@example.test']);
        $account->assignRole(Role::Student->value);
        $placement->student->forceFill(['user_id' => $account->id])->save();
        Invitation::factory()->create(['user_id' => $account->id, 'placement_id' => $placement->id, 'email' => $account->email]);

        foreach ([DocumentType::Contract, DocumentType::SignedEvaluation, DocumentType::Report] as $type) {
            $document = Document::factory()->create(['placement_id' => $placement->id, 'type' => $type, 'path' => $placement->id.'/'.$type->value.'.pdf']);
            Storage::disk('documents')->put($document->path, '%PDF-1.4 '.$type->value);
        }

        $run = ImportRun::factory()->create(['kind' => ImportKind::Placements]);
        ImportRow::factory()->create(['import_run_id' => $run->id, 'target_type' => Placement::class, 'target_id' => $placement->id, 'payload' => ['dni' => '12345678Z']]);

        activity('placements')->performedOn($placement)->causedBy($account)->withProperties(['placement_id' => $placement->id])->log('student_did_something');

        return [$tutor, $placement->refresh(), $account];
    }

    /** purge_after in the past and the admin notice older than notice_days. */
    public static function expire(Placement $placement, ?CarbonImmutable $noticeAt = null): void
    {
        Placement::query()->whereKey($placement->id)->update([
            'purge_after' => CarbonImmutable::today()->subDay()->toDateString(),
            'purge_notified_at' => ($noticeAt ?? CarbonImmutable::now()->subDays(31))->toDateTimeString(),
        ]);
    }

    /**
     * Row counts of every table the purge touches (for "dry-run changes nothing").
     *
     * @return array<string, int>
     */
    public static function snapshot(): array
    {
        $tables = ['placements', 'placement_periods', 'placement_tutors', 'placement_instructors', 'individual_plans', 'plan_modules',
            'plan_outcomes', 'plan_activities', 'follow_ups', 'follow_up_outcomes', 'student_reflections', 'evaluations',
            'evaluation_module_grades', 'evaluation_competency_grades', 'documents', 'tasks', 'invitations', 'import_rows',
            'import_runs', 'students', 'users', 'instructors', 'companies', 'activity_log'];
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $counts['natural_person_cifs'] = DB::table('companies')->where('cif', 'like', 'SEUD-%')->count();

        return $counts;
    }
}
