<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Enums\CycleLevel;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Shared\Normalizers\Text;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Str;

/**
 * Create or edit a cycle (admin). Cycles are never deleted: they are deactivated (placements point at them).
 */
final class SaveCycle
{
    public function __invoke(?Cycle $cycle, string $code, string $nameEu, CycleLevel $level, bool $active = true): Cycle
    {
        $cycle ??= new Cycle;
        $cycle->fill([
            'code' => Str::upper(Text::compactUpper($code)),
            'name_eu' => Text::squish($nameEu),
            'level' => $level,
            'active' => $active,
        ]);
        $wasNew = ! $cycle->exists;
        $cycle->save();

        SecurityLog::event($wasNew ? 'cycle_created' : 'cycle_updated', ['cycle_id' => $cycle->id]);

        return $cycle;
    }
}
