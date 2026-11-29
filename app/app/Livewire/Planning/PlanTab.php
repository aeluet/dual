<?php

namespace App\Livewire\Planning;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\CoverageCalculator;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Support\PlanMatrix;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Plan tab of the placement file (E11):
 *
 *   <livewire:planning.plan-tab :placement="$placement" />
 *
 *  - own tutor: status, link to the editor, coverage + warning before the Jarraipena 3/3
 *    (RF-PLA-05) and the matrix (RF-PLA-04);
 *  - student: the active plan and its matrix, read only (RF-PLA-07); a draft is not shown;
 *  - admin never gets here (C-10, IndividualPlanPolicy).
 */
class PlanTab extends Component
{
    #[Locked]
    public int $placementId;

    public function mount(Placement $placement): void
    {
        $this->authorize('viewAny', [IndividualPlan::class, $placement]);
        $this->placementId = $placement->id;
    }

    public function render(MatrixBuilder $matrices, CoverageCalculator $coverages): View
    {
        /** @var User $user */
        $user = auth()->user();
        $placement = Placement::visibleTo($user)->findOrFail($this->placementId);
        $this->authorize('viewAny', [IndividualPlan::class, $placement]);

        $isTutor = $placement->isTutoredBy($user);
        $plan = IndividualPlan::query()->where('placement_id', $placement->id)->first();
        $visiblePlan = $plan !== null && $user->can('view', $plan) ? $plan : null;

        $matrix = null;
        $coverage = null;
        $warn = false;
        $missing = [];
        if ($visiblePlan !== null) {
            $visiblePlan->setRelation('placement', $placement);
            $matrix = $matrices->forPlan($visiblePlan);
            if ($visiblePlan->isActive()) {
                $coverage = $coverages->forPlan($visiblePlan);
                $finalClosed = FollowUp::query()
                    ->where('placement_id', $placement->id)
                    ->where('sequence', FollowUp::COUNT)
                    ->where('status', FollowUpStatus::Closed->value)
                    ->exists();
                $warn = $isTutor && $coverage->needsWarning($finalClosed);
                $missing = $warn ? self::missingCodes($matrix, $coverage->missing) : [];
            }
        }

        return view('livewire.planning.plan-tab', [
            'placement' => $placement,
            'plan' => $visiblePlan,
            'isTutor' => $isTutor,
            'matrix' => $matrix,
            'coverage' => $coverage,
            'warn' => $warn,
            'missing' => $missing,
        ]);
    }

    /**
     * @param  list<int>  $missing
     * @return list<array{code: string, text: string}>
     */
    private static function missingCodes(PlanMatrix $matrix, array $missing): array
    {
        $codes = [];
        foreach ($matrix->modules as $module) {
            foreach ($module->outcomes as $outcome) {
                if (in_array($outcome->planOutcomeId, $missing, true)) {
                    $codes[] = ['code' => (string) __('plan.outcome_code', ['module' => $module->number, 'number' => $outcome->number]), 'text' => $outcome->text];
                }
            }
        }

        return $codes;
    }
}
