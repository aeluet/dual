<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanTemplate;
use App\Domain\Planning\Support\PlanPayload;

/**
 * RF-PLA-06: fills a plan from a template of the same cycle, or from the plan of another
 * student of the same cycle (copy, months included). Replaces the current content.
 * Authorisation (PlanTemplatePolicy::use / IndividualPlanPolicy::view on the source) is the caller's.
 */
final class ApplyPlanTemplate
{
    public function __construct(private readonly ReplacePlanContent $replace) {}

    /** @return int modules/IE skipped */
    public function __invoke(IndividualPlan $plan, PlanTemplate $template): int
    {
        if ($template->cycle_id !== (int) $plan->placement()->value('cycle_id')) {
            throw PlanChangeRejected::otherCycle();
        }

        return ($this->replace)($plan, (array) $template->payload);
    }

    /** @return int modules/IE skipped */
    public function fromPlan(IndividualPlan $plan, IndividualPlan $source): int
    {
        if ($source->id === $plan->id) {
            throw PlanChangeRejected::invalidSelection();
        }
        if ((int) $source->placement()->value('cycle_id') !== (int) $plan->placement()->value('cycle_id')) {
            throw PlanChangeRejected::otherCycle();
        }

        return ($this->replace)($plan, PlanPayload::fromPlan($source, withMonths: true));
    }
}
