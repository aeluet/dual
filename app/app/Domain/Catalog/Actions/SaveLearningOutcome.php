<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Shared\Normalizers\Text;
use App\Models\User;

/**
 * Manual edit of an IE (RF-CAT-03/06, Basque only). Plans and evaluations keep their own snapshot (RF-CAT-05),
 * so editing here never changes what was already done. Tutor changes are notified (C-12).
 */
final class SaveLearningOutcome
{
    public function __construct(private readonly NotifyCatalogChange $notify) {}

    public function __invoke(Module $module, ?LearningOutcome $outcome, int $number, string $text, bool $active, User $actor): LearningOutcome
    {
        $outcome ??= new LearningOutcome(['module_id' => $module->id]);
        $outcome->fill(['number' => $number, 'text_eu' => Text::squish($text), 'active' => $active]);
        $dirty = $outcome->isDirty() || ! $outcome->exists;
        $outcome->save();

        if ($dirty) {
            $cycle = Cycle::query()->findOrFail($module->cycle_id);
            ($this->notify)($cycle, $actor, 'outcome');
        }

        return $outcome;
    }
}
