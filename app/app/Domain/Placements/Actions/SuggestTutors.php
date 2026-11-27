<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Models\Placement;

/**
 * RF-TUT-03 (PUEDE): suggests tutors who already have students of the same company or cycle
 * as the given placements. It only suggests; it never assigns.
 * Ranking: same company first, then same cycle; ties by number of matching students.
 */
final class SuggestTutors
{
    /**
     * @param  iterable<Placement>  $placements
     * @return list<array{tutor_id: int, reason: 'company'|'cycle', matches: int}>
     */
    public function __invoke(iterable $placements, int $limit = 3): array
    {
        $companyIds = [];
        $cycleIds = [];
        $exclude = [];
        foreach ($placements as $placement) {
            if ($placement->company_id !== null) {
                $companyIds[$placement->company_id] = true;
            }
            $cycleIds[$placement->cycle_id] = true;
            $exclude[] = $placement->id;
        }

        if ($cycleIds === []) {
            return [];
        }

        $byCompany = $this->countBy('company_id', array_keys($companyIds), $exclude);
        $byCycle = $this->countBy('cycle_id', array_keys($cycleIds), $exclude);

        $suggestions = [];
        foreach ($byCompany as $tutorId => $matches) {
            $suggestions[$tutorId] = ['tutor_id' => $tutorId, 'reason' => 'company', 'matches' => $matches];
        }
        foreach ($byCycle as $tutorId => $matches) {
            $suggestions[$tutorId] ??= ['tutor_id' => $tutorId, 'reason' => 'cycle', 'matches' => $matches];
        }

        $list = array_values($suggestions);
        usort($list, fn (array $a, array $b): int => [$a['reason'] === 'company' ? 0 : 1, -$a['matches'], $a['tutor_id']]
            <=> [$b['reason'] === 'company' ? 0 : 1, -$b['matches'], $b['tutor_id']]);

        return array_slice($list, 0, $limit);
    }

    /**
     * @param  list<int>  $values
     * @param  list<int>  $exclude
     * @return array<int, int>
     */
    private function countBy(string $column, array $values, array $exclude): array
    {
        if ($values === []) {
            return [];
        }

        $rows = Placement::query()
            ->whereNotNull('tutor_id')
            ->whereIn($column, $values)
            ->whereNotIn('id', $exclude === [] ? [0] : $exclude)
            ->groupBy('tutor_id')
            ->selectRaw('tutor_id, count(*) as aggregate')
            ->toBase()
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->tutor_id] = (int) $row->aggregate;
        }

        return $counts;
    }
}
