<?php

namespace App\Livewire\FollowUps;

use App\Domain\FollowUps\Actions\CloseFollowUp;
use App\Domain\FollowUps\Actions\InstructorOnDate;
use App\Domain\FollowUps\Actions\OpenFollowUp;
use App\Domain\FollowUps\Actions\ReopenFollowUp;
use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Enums\FollowUpAttendee;
use App\Domain\FollowUps\Enums\FollowUpType;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Support\FollowUpData;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Actions\SaveFollowUpDegrees;
use App\Domain\Planning\CoverageCalculator;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\PlanDegrees;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Support\TaskLabel;
use App\Domain\Tasks\TaskStateResolver;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

/**
 * Seguimientos tab of the placement file (E9, RF-SEG-01…05, RF-INS-03, UX-07):
 *
 *   <livewire:follow-ups.panel :placement="$placement" />
 *
 * Always 3 cards (1/3, 2/3, 3/3). The own tutor fills one in (draft), closes it (completes its
 * task) and reopens it (history). Closed follow-ups are read only. Admin never reaches this
 * component (C-10: FollowUpPolicy), students neither. The IE + degree block is shown only with
 * features.planning (A-3, E11): the IE of the ACTIVE plan only (RF-PLA-03), degree 1–5 per IE
 * (P-3, ADR-0018), stored in follow_up_outcomes; the 3/3 warns about IE still unworked (RF-PLA-05). Single column, full-width fields: usable at 320 px (UX-07).
 */
class Panel extends Component
{
    #[Locked]
    public int $placementId;

    /** Sequence of the follow-up being edited (null = none). */
    #[Locked]
    public ?int $editing = null;

    /** Sequence of the follow-up waiting for the reopen confirmation. */
    #[Locked]
    public ?int $reopening = null;

    public string $held_on = '';

    public string $type = '';

    /** @var list<string> */
    public array $attendees = [];

    public string $observations = '';

    public string $incidents = '';

    public string $agreements = '';

    public bool $has_incident = false;

    /** @var array<string, string> P-1 extra fields (config dual.follow_ups.extra_fields) */
    public array $extra = [];

    /** @var array<int|string, string> E11: plan_outcome_id => '' (not worked) | '1'..'5' */
    public array $degrees = [];

    public function mount(Placement $placement): void
    {
        $this->authorize('viewAny', [FollowUp::class, $placement]);
        $this->placementId = $placement->id;
    }

    public function edit(int $sequence, OpenFollowUp $open): void
    {
        $placement = $this->placement();
        $this->authorize('create', [FollowUp::class, $placement]);
        if ($sequence < 1 || $sequence > FollowUp::COUNT) {
            abort(404);
        }

        $followUp = $open($placement, $sequence);
        $this->authorize('update', $followUp);

        $this->editing = $sequence;
        $this->held_on = $followUp->held_on?->toDateString() ?? '';
        $this->type = $followUp->type->value ?? '';
        $this->attendees = $followUp->attendees ?? [];
        $this->observations = (string) $followUp->observations;
        $this->incidents = (string) $followUp->incidents;
        $this->agreements = (string) $followUp->agreements;
        $this->has_incident = $followUp->has_incident;
        $this->degrees = [];
        $plan = $this->activePlan($placement);
        foreach ($plan !== null ? SaveFollowUpDegrees::outcomeIds($plan) : [] as $planOutcomeId) {
            $this->degrees[$planOutcomeId] = '';
        }
        foreach ($followUp->outcomes()->get() as $row) {
            $this->degrees[$row->plan_outcome_id] = (string) $row->degree;
        }
        $this->extra = [];
        foreach ($this->extraFields($sequence) as $key) {
            $value = $followUp->extra[$key] ?? '';
            $this->extra[$key] = is_scalar($value) ? (string) $value : '';
        }
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->authorize('viewAny', [FollowUp::class, $this->placement()]);
        $this->editing = null;
        $this->resetValidation();
    }

    public function save(SaveFollowUp $save, SaveFollowUpDegrees $saveDegrees): void
    {
        $followUp = $this->editingFollowUp();
        $this->authorize('update', $followUp);
        $this->validate($this->rules(false), [], $this->validationAttributes());

        try {
            DB::transaction(function () use ($save, $saveDegrees, $followUp): void {
                $save($followUp, $this->data());
                $this->saveDegrees($saveDegrees, $followUp);
            });
        } catch (PlanChangeRejected $e) {
            $this->addError('degrees', (string) __('plan.errors.'.$e->reason, $e->params));

            return;
        }

        $this->dispatch('announce', message: __('follow_ups.panel.saved', ['label' => $this->label($followUp->sequence)]), level: 'success');
    }

    /** Validates the closing rules first, then asks for confirmation (UX-04). */
    public function askClose(): void
    {
        $followUp = $this->editingFollowUp();
        $this->authorize('close', $followUp);
        $this->validate($this->rules(true), [], $this->validationAttributes());

        $this->dispatch('dialog-open', id: 'close-follow-up');
    }

    public function close(SaveFollowUp $save, CloseFollowUp $close, SaveFollowUpDegrees $saveDegrees): void
    {
        $followUp = $this->editingFollowUp();
        $this->authorize('close', $followUp);
        $this->validate($this->rules(true), [], $this->validationAttributes());

        /** @var User $user */
        $user = auth()->user();
        try {
            DB::transaction(function () use ($save, $close, $saveDegrees, $followUp, $user): void {
                $saved = $save($followUp, $this->data());
                $this->saveDegrees($saveDegrees, $saved);
                $close($saved, $user);
            });
        } catch (PlanChangeRejected $e) {
            $this->dispatch('dialog-close', id: 'close-follow-up');
            $this->addError('degrees', (string) __('plan.errors.'.$e->reason, $e->params));

            return;
        }

        $this->editing = null;
        $this->dispatch('dialog-close', id: 'close-follow-up');
        $this->dispatch('announce', message: __('follow_ups.panel.closed', ['label' => $this->label($followUp->sequence)]), level: 'success');
    }

    public function askReopen(int $sequence): void
    {
        $followUp = $this->followUp($sequence);
        $this->authorize('reopen', $followUp);

        $this->reopening = $sequence;
        $this->dispatch('dialog-open', id: 'reopen-follow-up');
    }

    public function reopen(ReopenFollowUp $reopen): void
    {
        if ($this->reopening === null) {
            return;
        }
        $followUp = $this->followUp($this->reopening);
        $this->authorize('reopen', $followUp);

        /** @var User $user */
        $user = auth()->user();
        $reopen($followUp, $user);

        $this->reopening = null;
        $this->dispatch('dialog-close', id: 'reopen-follow-up');
        $this->dispatch('announce', message: __('follow_ups.panel.reopened', ['label' => $this->label($followUp->sequence)]), level: 'success');
    }

    /** @return array<string, mixed> */
    protected function rules(bool $closing): array
    {
        $max = (int) config('dual.follow_ups.text_max', 5000);
        $rules = [
            'held_on' => [$closing ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'type' => [$closing ? 'required' : 'nullable', Rule::enum(FollowUpType::class)],
            'attendees' => ['array'],
            'attendees.*' => [Rule::enum(FollowUpAttendee::class)],
            'observations' => ['nullable', 'string', 'max:'.$max],
            'incidents' => [Rule::requiredIf($this->has_incident), 'nullable', 'string', 'max:'.$max],
            'agreements' => ['nullable', 'string', 'max:'.$max],
            'has_incident' => ['boolean'],
            'degrees' => ['array'],
            'degrees.*' => ['nullable', Rule::in(['', '1', '2', '3', '4', '5'])],
        ];
        if ($closing) {
            $rules['held_on'][] = 'before_or_equal:today';
        }
        foreach ($this->extraFields((int) $this->editing) as $key) {
            $rules['extra.'.$key] = ['nullable', 'string', 'max:'.$max];
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attrs = [];
        foreach (['held_on', 'type', 'attendees', 'observations', 'incidents', 'agreements', 'has_incident'] as $field) {
            $attrs[$field] = (string) __('follow_ups.fields.'.$field);
        }
        foreach ($this->extraFields((int) $this->editing) as $key) {
            $attrs['extra.'.$key] = (string) __('follow_ups.extra.'.$key);
        }

        return $attrs;
    }

    /** E11: degrees only with features.planning; the action keeps only the active plan's IE. */
    private function saveDegrees(SaveFollowUpDegrees $saveDegrees, FollowUp $followUp): void
    {
        if (! (bool) config('dual.features.planning')) {
            return;
        }
        $saveDegrees($followUp, $this->degrees);
    }

    /** The placement's plan when it is active (RF-PLA-03), with its modules and IE. */
    private function activePlan(Placement $placement): ?IndividualPlan
    {
        if (! (bool) config('dual.features.planning')) {
            return null;
        }
        $plan = IndividualPlan::query()->where('placement_id', $placement->id)->with('modules.outcomes')->first();

        return $plan !== null && $plan->isActive() ? $plan : null;
    }

    private function data(): FollowUpData
    {
        return new FollowUpData(
            heldOn: $this->held_on !== '' ? CarbonImmutable::parse($this->held_on)->startOfDay() : null,
            type: $this->type !== '' ? FollowUpType::from($this->type) : null,
            attendees: array_map(fn (string $a): FollowUpAttendee => FollowUpAttendee::from($a), $this->attendees),
            observations: $this->observations,
            incidents: $this->incidents,
            agreements: $this->agreements,
            hasIncident: $this->has_incident,
            extra: array_intersect_key($this->extra, array_flip($this->extraFields((int) $this->editing))),
        );
    }

    /** @return list<string> */
    private function extraFields(int $sequence): array
    {
        $fields = config('dual.follow_ups.extra_fields.'.$sequence, []);

        return is_array($fields) ? array_values(array_filter($fields, 'is_string')) : [];
    }

    private function label(int $sequence): string
    {
        return TaskLabel::for(TaskType::FollowUp, $sequence);
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    private function followUp(int $sequence): FollowUp
    {
        return FollowUp::query()
            ->where('placement_id', $this->placement()->id)
            ->where('sequence', $sequence)
            ->firstOrFail();
    }

    private function editingFollowUp(): FollowUp
    {
        abort_if($this->editing === null, 404);

        return $this->followUp($this->editing);
    }

    public function render(TaskStateResolver $states): View
    {
        $placement = $this->placement();
        $this->authorize('viewAny', [FollowUp::class, $placement]);

        $followUps = FollowUp::query()
            ->where('placement_id', $placement->id)
            ->with(['task', 'instructor', 'outcomes'])
            ->get()
            ->keyBy('sequence');

        $plan = $this->activePlan($placement);
        $unworked = [];
        if ($plan !== null && $this->editing === FollowUp::COUNT) {
            // RF-PLA-05: before closing the 3/3, list the IE no closed follow-up has graded yet.
            $coverage = (new CoverageCalculator)->calculate(
                SaveFollowUpDegrees::outcomeIds($plan),
                app(PlanDegrees::class)->forPlan($plan, exceptSequence: FollowUp::COUNT),
            );
            $unworked = $coverage->missing;
        }

        $today = CarbonImmutable::now();
        $cards = [];
        for ($n = 1; $n <= FollowUp::COUNT; $n++) {
            /** @var FollowUp|null $followUp */
            $followUp = $followUps->get($n);
            $task = $followUp?->task;
            $cards[$n] = [
                'sequence' => $n,
                'label' => $this->label($n),
                'followUp' => $followUp,
                'task' => $task,
                'state' => $task !== null ? $states->resolve($task, $today) : null,
            ];
        }

        $editingInstructor = null;
        if ($this->editing !== null && $this->held_on !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->held_on)) {
            $id = app(InstructorOnDate::class)($placement, CarbonImmutable::parse($this->held_on));
            $editingInstructor = $id !== null ? Instructor::query()->find($id) : null;
        }

        return view('livewire.follow-ups.panel', [
            'cards' => $cards,
            'history' => $this->history($followUps),
            'types' => FollowUpType::options(),
            'attendeeOptions' => FollowUpAttendee::options(),
            'extraFields' => $this->editing !== null ? $this->extraFields($this->editing) : [],
            'planning' => (bool) config('dual.features.planning'),
            'plan' => $plan,
            'unworked' => $unworked,
            'editingInstructor' => $editingInstructor,
            'reopeningLabel' => $this->reopening !== null ? $this->label($this->reopening) : null,
        ]);
    }

    /**
     * Closings and reopenings of each follow-up (RF-SEG-05), newest first.
     *
     * @param  Collection<int, FollowUp>  $followUps
     * @return Collection<int|string, \Illuminate\Database\Eloquent\Collection<int, Activity>> keyed by sequence
     */
    private function history(Collection $followUps): Collection
    {
        if ($followUps->isEmpty()) {
            return new Collection;
        }
        $sequences = $followUps->mapWithKeys(fn (FollowUp $f): array => [$f->id => $f->sequence]);

        return Activity::query()
            ->where('subject_type', FollowUp::class)
            ->whereIn('subject_id', $sequences->keys()->all())
            ->whereIn('event', ['follow_up_closed', 'follow_up_reopened'])
            ->with('causer')
            ->latest('id')
            ->get()
            ->groupBy(fn (Activity $a): int => (int) $sequences->get((int) $a->subject_id));
    }
}
