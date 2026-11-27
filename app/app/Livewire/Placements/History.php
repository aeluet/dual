<?php

namespace App\Livewire\Placements;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

/**
 * Historial tab (RF-EXP-04): who, when, which field, old → new, from spatie/activitylog for the
 * placement, its student, tutor and instructor history rows and its instructors.
 * The DNI is never logged (Student::getActivitylogOptions) and never shown; ids are
 * resolved to names; unknown fields are listed by label only.
 */
class History extends Component
{
    use WithPagination;

    #[Locked]
    public Placement $placement;

    public function mount(): void
    {
        $this->authorize('viewHistory', $this->placement);
    }

    #[On('placement-updated')]
    public function refreshHistory(): void
    {
        // re-render
    }

    /** Fields that may be shown with their values (never dni/dni_hash/phone). */
    private const SHOWN = [
        'first_name', 'last_name_1', 'last_name_2', 'sex', 'email', 'user_id',
        'cycle_id', 'company_id', 'tutor_id', 'modality', 'contract_type', 'starts_on', 'ends_on',
        'status', 'withdrawn_on', 'withdrawal_reason', 'invitation_status',
        'user_id', 'from_date', 'to_date', 'instructor_id', 'last_names', 'position', 'name', 'territory', 'cif',
    ];

    public function render(): View
    {
        $this->authorize('viewHistory', $this->placement);
        $p = $this->placement;

        $instructorIds = PlacementInstructor::query()->where('placement_id', $p->id)->pluck('instructor_id')->all();

        $activities = Activity::query()
            ->where(function ($q) use ($p, $instructorIds): void {
                $q->where(fn ($w) => $w->where('subject_type', Placement::class)->where('subject_id', $p->id))
                    ->orWhere(fn ($w) => $w->where('subject_type', Student::class)->where('subject_id', $p->student_id))
                    ->orWhere(fn ($w) => $w->where('subject_type', PlacementTutor::class)
                        ->whereIn('subject_id', PlacementTutor::query()->select('id')->where('placement_id', $p->id)))
                    ->orWhere(fn ($w) => $w->where('subject_type', PlacementInstructor::class)
                        ->whereIn('subject_id', PlacementInstructor::query()->select('id')->where('placement_id', $p->id)))
                    ->orWhere(fn ($w) => $w->where('subject_type', Instructor::class)->whereIn('subject_id', $instructorIds === [] ? [0] : $instructorIds));
            })
            ->with('causer')
            ->latest('id')
            ->paginate(20, pageName: 'history');

        return view('livewire.placements.history', [
            'activities' => $activities,
            'entries' => $this->entries(collect($activities->items())),
        ]);
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @return array<int, list<array{field: string, old: string, new: string}>>
     */
    private function entries(Collection $activities): array
    {
        $ids = ['users' => [], 'companies' => [], 'cycles' => [], 'instructors' => []];
        foreach ($activities as $activity) {
            foreach (['old', 'attributes'] as $side) {
                foreach ((array) ($activity->attribute_changes?->get($side) ?? []) as $field => $value) {
                    if ($value === null || ! is_scalar($value)) {
                        continue;
                    }
                    match ($field) {
                        'tutor_id', 'user_id' => $ids['users'][] = (int) $value,
                        'company_id' => $ids['companies'][] = (int) $value,
                        'cycle_id' => $ids['cycles'][] = (int) $value,
                        'instructor_id' => $ids['instructors'][] = (int) $value,
                        default => null,
                    };
                }
            }
        }

        $names = [
            'users' => User::query()->whereKey($ids['users'])->pluck('name', 'id')->all(),
            'companies' => Company::query()->whereKey($ids['companies'])->pluck('name', 'id')->all(),
            'cycles' => Cycle::query()->whereKey($ids['cycles'])->pluck('code', 'id')->all(),
            'instructors' => Instructor::query()->whereKey($ids['instructors'])->get(['id', 'first_name', 'last_names'])->mapWithKeys(fn (Instructor $i) => [$i->id => $i->full_name])->all(),
        ];

        $entries = [];
        foreach ($activities as $activity) {
            $old = (array) ($activity->attribute_changes?->get('old') ?? []);
            $new = (array) ($activity->attribute_changes?->get('attributes') ?? []);
            $rows = [];
            foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $field) {
                $field = (string) $field;
                $shown = in_array($field, self::SHOWN, true);
                $rows[] = [
                    'field' => $this->label($activity->subject_type, $field),
                    'old' => $shown ? $this->value($field, $old[$field] ?? null, $names) : '•••',
                    'new' => $shown ? $this->value($field, $new[$field] ?? null, $names) : '•••',
                ];
            }
            $entries[$activity->id] = $rows;
        }

        return $entries;
    }

    private function label(?string $subjectType, string $field): string
    {
        $group = match ($subjectType) {
            Student::class => 'student',
            PlacementTutor::class => 'tutor',
            PlacementInstructor::class, Instructor::class => 'instructor',
            default => 'placement',
        };
        $key = 'placement_file.history.fields.'.$group.'.'.$field;

        return Lang::has($key) ? (string) __($key) : $field;
    }

    /**
     * @param  array<string, array<int|string, mixed>>  $names
     */
    private function value(string $field, mixed $value, array $names): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (! is_scalar($value)) {
            return '…';
        }

        $lookup = match ($field) {
            'tutor_id', 'user_id' => 'users',
            'company_id' => 'companies',
            'cycle_id' => 'cycles',
            'instructor_id' => 'instructors',
            default => null,
        };
        if ($lookup !== null) {
            $name = $names[$lookup][(int) $value] ?? null;

            return is_scalar($name) ? (string) $name : '#'.$value;
        }

        $enumKey = match ($field) {
            'status' => 'placements.statuses.',
            'modality' => 'placements.modalities.',
            'contract_type' => 'placements.contract_types.',
            'invitation_status' => 'placements.invitation_statuses.',
            'sex' => 'students.sex.',
            default => null,
        };
        if ($enumKey !== null && Lang::has($enumKey.$value)) {
            return (string) __($enumKey.$value);
        }

        if (in_array($field, ['starts_on', 'ends_on', 'withdrawn_on', 'from_date', 'to_date'], true)) {
            try {
                return format_date(CarbonImmutable::parse((string) $value));
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        return (string) $value;
    }
}
