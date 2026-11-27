<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\Module;
use App\Domain\Shared\Normalizers\Text;
use App\Models\User;

/**
 * Manual edit of a module (RF-CAT-03): admin any cycle, tutor their cycles (authorised by the caller).
 * Tutor changes are notified (C-12). Never deleted, only deactivated.
 */
final class SaveModule
{
    public function __construct(private readonly NotifyCatalogChange $notify) {}

    public function __invoke(Cycle $cycle, ?Module $module, int $number, string $name, bool $active, User $actor): Module
    {
        $module ??= new Module(['cycle_id' => $cycle->id]);
        $module->fill(['number' => $number, 'name' => Text::squish($name), 'active' => $active]);
        $dirty = $module->isDirty() || ! $module->exists;
        $module->save();

        if ($dirty) {
            ($this->notify)($cycle, $actor, 'module');
        }

        return $module;
    }
}
