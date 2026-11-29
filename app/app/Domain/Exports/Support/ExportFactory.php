<?php

namespace App\Domain\Exports\Support;

use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Sheets\CycleStatusExport;
use App\Domain\Exports\Sheets\TutorWorkloadExport;
use App\Domain\Placements\Exports\PlacementsExport;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\PlacementFilters;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * E16: builds the laravel-excel export object of each kind, always on behalf of a user (the
 * placements list goes through Placement::visibleTo). Also counts the rows to decide whether an
 * export is small enough to be downloaded at once (config('dual.exports.sync_max_rows')).
 */
final class ExportFactory
{
    /** @param  array<string, mixed>  $filters */
    public function make(ExportKind $kind, User $user, array $filters, ?CarbonImmutable $today = null): object
    {
        $today ??= CarbonImmutable::now();

        return match ($kind) {
            ExportKind::Placements => new PlacementsExport($user, $this->placementFilters($user, $filters)),
            ExportKind::TutorWorkload => new TutorWorkloadExport(self::year($filters), $today),
            ExportKind::CycleStatus => new CycleStatusExport(self::year($filters), $today),
        };
    }

    /** @param  array<string, mixed>  $filters */
    public function placementFilters(User $user, array $filters): PlacementFilters
    {
        return PlacementFilters::fromArray($filters, allowDniSearch: $user->can('searchByDni', Student::class));
    }

    /** @param  array<string, mixed>  $filters */
    public function countPlacements(User $user, array $filters): int
    {
        return $this->placementFilters($user, $filters)->apply(Placement::visibleTo($user))->count();
    }

    /**
     * Names of the filters in use, never their values (a search may be a DNI): for the logs.
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    public static function filterNames(array $filters): array
    {
        return array_keys(array_filter($filters, fn (mixed $v): bool => $v !== null && $v !== ''));
    }

    /** @param  array<string, mixed>  $filters */
    private static function year(array $filters): ?int
    {
        return isset($filters['year']) && is_numeric($filters['year']) ? (int) $filters['year'] : null;
    }
}
