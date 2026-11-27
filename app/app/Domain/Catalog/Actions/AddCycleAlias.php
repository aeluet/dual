<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Shared\Normalizers\CycleName;
use App\Support\Logging\SecurityLog;

/**
 * Adds an alternative name of a cycle as it appears in an Excel (RF-IMP-10). Stored normalised and unique:
 * returns null when the text is empty or already belongs to ANOTHER cycle (the existing alias is kept).
 */
final class AddCycleAlias
{
    public function __invoke(Cycle $cycle, string $rawName, AliasSource $source): ?CycleAlias
    {
        $normalized = CycleName::normalize($rawName);
        if ($normalized === '') {
            return null;
        }

        $existing = CycleAlias::query()->where('alias', $normalized)->first();
        if ($existing !== null) {
            return $existing->cycle_id === $cycle->id ? $existing : null;
        }

        $alias = CycleAlias::query()->create(['cycle_id' => $cycle->id, 'alias' => $normalized, 'source' => $source]);
        SecurityLog::event('cycle_alias_created', ['cycle_id' => $cycle->id, 'alias_id' => $alias->id]);

        return $alias;
    }
}
