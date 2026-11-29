<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Identity\Models\Invitation;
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
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * SEC-28 (ADR-0024): every personal datum the app holds about a student, for the exercise of the
 * rights of access/rectification (GDPR art. 15-16). Plain arrays (JSON or PDF are built from it).
 *
 *  - the DNI is included decrypted: it is the data subject's own data;
 *  - submitted reflections are included (config dual.retention.export_includes_reflections,
 *    default true): they are the student's own writing; drafts too, since they are stored;
 *  - documents are listed (type, name, version, date); the files are downloaded from the file;
 *  - other people's contact data (instructor phone/email, tutor email) are NOT included.
 * Read only: the caller authorises (StudentPolicy::export) and audits.
 */
final class BuildStudentDataExport
{
    /** @return array<string, mixed> */
    public function __invoke(Student $student): array
    {
        $user = $student->user_id !== null ? User::query()->find($student->user_id) : null;
        $withReflections = (bool) config('dual.retention.export_includes_reflections', true);

        $placements = Placement::query()->where('student_id', $student->id)
            ->with(['academicYear', 'cycle', 'company'])
            ->orderBy('starts_on')->orderBy('id')
            ->get();

        return [
            'generated_at' => now()->toIso8601String(),
            'controller' => (string) config('dual.centre.name'),
            'student' => [
                'dni' => $student->dni,
                'first_name' => $student->first_name,
                'last_name_1' => $student->last_name_1,
                'last_name_2' => $student->last_name_2,
                'sex' => $student->sex,
                'email' => $student->email,
                'created_at' => self::date($student->created_at),
            ],
            'account' => $user === null ? null : [
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'active' => $user->active,
                'last_login_at' => self::date($user->last_login_at),
                'created_at' => self::date($user->created_at),
            ],
            'placements' => $placements->map(fn (Placement $p): array => $this->placement($p, $withReflections))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function placement(Placement $p, bool $withReflections): array
    {
        return [
            'id' => $p->id,
            'academic_year' => $p->academicYear->code ?? null,
            'cycle' => $p->cycle !== null ? $p->cycle->code.' · '.$p->cycle->name_eu : null,
            'company' => $p->company === null ? null : ['name' => $p->company->name, 'cif' => $p->company->cif, 'territory' => $p->company->territory],
            'modality' => $p->modality->value,
            'contract_type' => $p->contract_type?->value,
            'source' => $p->source->value,
            'starts_on' => self::date($p->starts_on),
            'ends_on' => self::date($p->ends_on),
            'status' => $p->status->value,
            'withdrawn_on' => self::date($p->withdrawn_on),
            'withdrawal_reason' => $p->withdrawal_reason,
            'prior_company' => $p->prior_company_cif === null && $p->prior_company_name === null ? null : [
                'cif' => $p->prior_company_cif,
                'name' => $p->prior_company_name,
                'starts_on' => self::date($p->prior_starts_on),
                'ends_on' => self::date($p->prior_ends_on),
                'hours' => $p->prior_hours,
            ],
            'imported_columns' => $p->raw_import,
            'purge_after' => self::date($p->purge_after),
            'tutors' => PlacementTutor::query()->where('placement_id', $p->id)->with('tutor')->orderBy('from_date')->get()
                ->map(fn (PlacementTutor $t): array => ['name' => $t->tutor?->name, 'from' => self::date($t->from_date), 'to' => self::date($t->to_date)])->all(),
            'instructors' => PlacementInstructor::query()->where('placement_id', $p->id)->with('instructor')->orderBy('from_date')->get()
                ->map(fn (PlacementInstructor $i): array => ['name' => $i->instructor?->full_name, 'position' => $i->instructor?->position, 'from' => self::date($i->from_date), 'to' => self::date($i->to_date)])->all(),
            'periods' => PlacementPeriod::query()->where('placement_id', $p->id)->orderBy('starts_on')->get()
                ->map(fn (PlacementPeriod $r): array => [
                    'starts_on' => self::date($r->starts_on), 'ends_on' => self::date($r->ends_on), 'weekdays' => implode(',', $r->weekdays),
                    'slot1' => trim(($r->slot1_start ?? '').'-'.($r->slot1_end ?? ''), '-'), 'slot2' => trim(($r->slot2_start ?? '').'-'.($r->slot2_end ?? ''), '-'),
                    'hours_per_day' => $r->hours_per_day, 'total_hours' => $r->total_hours,
                ])->all(),
            'plan' => $this->plan($p),
            'follow_ups' => FollowUp::query()->where('placement_id', $p->id)->orderBy('sequence')->get()
                ->map(fn (FollowUp $f): array => [
                    'sequence' => $f->sequence, 'status' => $f->status->value, 'held_on' => self::date($f->held_on), 'type' => $f->type?->value,
                    'observations' => $f->observations, 'agreements' => $f->agreements, 'incidents' => $f->incidents,
                    'degrees' => FollowUpOutcome::query()->where('follow_up_id', $f->id)->get()
                        ->map(fn (FollowUpOutcome $o): array => ['plan_outcome_id' => $o->plan_outcome_id, 'degree' => $o->degree, 'comment' => $o->comment])->all(),
                ])->all(),
            'reflections' => $withReflections
                ? StudentReflection::query()->where('placement_id', $p->id)->orderBy('month')->get()
                    ->map(fn (StudentReflection $r): array => [
                        'month' => $r->month, 'submitted_at' => self::date($r->submitted_at), 'rating' => $r->rating,
                        'wants_meeting' => $r->wants_meeting, 'answers' => $r->answers, 'tutor_comment' => $r->tutor_comment,
                    ])->all()
                : null,
            'evaluation' => $this->evaluation($p),
            'documents' => Document::query()->where('placement_id', $p->id)->orderBy('created_at')->get()
                ->map(fn (Document $d): array => ['type' => $d->type->value, 'name' => $d->original_name, 'version' => $d->version, 'created_at' => self::date($d->created_at)])->all(),
            'invitations' => Invitation::query()->where('placement_id', $p->id)->orderBy('created_at')->get()
                ->map(fn (Invitation $i): array => ['email' => $i->email, 'sent_at' => self::date($i->created_at), 'expires_at' => self::date($i->expires_at), 'used_at' => self::date($i->used_at), 'revoked_at' => self::date($i->revoked_at)])->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function plan(Placement $p): ?array
    {
        $plan = IndividualPlan::query()->where('placement_id', $p->id)->first();
        if ($plan === null) {
            return null;
        }

        return [
            'status' => $plan->status->value,
            'activated_at' => self::date($plan->activated_at),
            'modules' => PlanModule::query()->where('plan_id', $plan->id)->orderBy('position')->get()
                ->map(fn (PlanModule $m): array => [
                    'module' => $m->module_number_snapshot.' '.$m->module_name_snapshot,
                    'outcomes' => PlanOutcome::query()->where('plan_module_id', $m->id)->orderBy('position')->get()
                        ->map(fn (PlanOutcome $o): array => [
                            'id' => $o->id,
                            'outcome' => $o->number_snapshot.'. '.$o->text_snapshot,
                            'activities' => PlanActivity::query()->where('plan_outcome_id', $o->id)->orderBy('position')->get()
                                ->map(fn (PlanActivity $a): array => ['description' => $a->description, 'from' => self::date($a->planned_from), 'to' => self::date($a->planned_to)])->all(),
                        ])->all(),
                ])->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function evaluation(Placement $p): ?array
    {
        $evaluation = Evaluation::query()->where('placement_id', $p->id)->first();
        if ($evaluation === null) {
            return null;
        }

        return [
            'status' => $evaluation->status->value,
            'evaluated_on' => self::date($evaluation->evaluated_on),
            'global_comment' => $evaluation->global_comment,
            'competency_average' => $evaluation->competency_avg?->toDecimalString(),
            'modules' => EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get()
                ->map(fn (EvaluationModuleGrade $g): array => [
                    'module' => trim(($g->module_number_snapshot ?? '').' '.$g->module_name_snapshot),
                    'outcome_grade' => $g->outcome_grade?->toDecimalString(),
                    'company_grade' => $g->company_grade?->toDecimalString(),
                    'module_contribution' => $g->module_contribution?->toDecimalString(),
                ])->all(),
            'competencies' => EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->with('competency')->get()
                ->map(fn (EvaluationCompetencyGrade $g): array => ['competency' => $g->competency?->name_eu, 'grade' => $g->grade?->toDecimalString()])->all(),
        ];
    }

    private static function date(?CarbonInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date->format('H:i:s') === '00:00:00' ? $date->toDateString() : $date->toIso8601String();
    }
}
