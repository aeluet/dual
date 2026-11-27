<?php

namespace App\Domain\Imports\Support;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;

/**
 * Persistence helpers shared by the three previews, and the rule that decides
 * what the apply step does with each row.
 */
final class ImportRows
{
    public const APPLY = 'apply';

    public const NOOP = 'noop';

    public const DISCARD = 'discard';

    public const FAIL = 'fail';

    /** Actions that need an explicit decision of the admin before they can be applied. */
    public const NEEDS_DECISION = [ImportRowAction::Conflict, ImportRowAction::PendingMatch];

    /**
     * Replace the rows of a run with new verdicts. Resolutions are kept when the row keeps its action.
     *
     * @param  list<RowVerdict>  $verdicts
     */
    public static function write(ImportRun $run, array $verdicts): void
    {
        /** @var array<int, ImportRow> $existing */
        $existing = $run->rows()->get()->keyBy('row_no')->all();

        foreach ($verdicts as $verdict) {
            $row = $existing[$verdict->rowNo] ?? new ImportRow(['import_run_id' => $run->id, 'row_no' => $verdict->rowNo]);
            unset($existing[$verdict->rowNo]);

            $keepResolution = $row->exists && $row->action === $verdict->action && $row->resolution !== null
                && ($row->resolution !== ImportRowResolution::Match || $verdict->action === ImportRowAction::PendingMatch);

            $row->fill([
                'action' => $verdict->action,
                'payload' => $verdict->payload,
                'errors' => $verdict->issues === [] ? null : $verdict->issues,
                'target_type' => $keepResolution && $row->resolution === ImportRowResolution::Match ? $row->target_type : $verdict->targetType,
                'target_id' => $keepResolution && $row->resolution === ImportRowResolution::Match ? $row->target_id : $verdict->targetId,
            ]);
            if (! $keepResolution) {
                $row->resolution = null;
            }
            $row->status = $row->resolution === null ? ImportRowStatus::Pending : ImportRowStatus::Resolved;
            $row->save();
        }

        foreach ($existing as $stale) {
            $stale->delete();
        }
    }

    /** What ApplyImportJob does with the row (UX-04 dialog counts use the same rule). */
    public static function decision(ImportRow $row): string
    {
        if ($row->resolution === ImportRowResolution::Discard) {
            return self::DISCARD;
        }

        return match ($row->action) {
            ImportRowAction::Error => self::FAIL,
            ImportRowAction::Unchanged => self::NOOP,
            ImportRowAction::Create, ImportRowAction::Update, ImportRowAction::Deactivate => self::APPLY,
            ImportRowAction::Conflict => in_array($row->resolution, [ImportRowResolution::Update, ImportRowResolution::Link], true) ? self::APPLY : self::DISCARD,
            ImportRowAction::PendingMatch => $row->resolution === ImportRowResolution::Match && $row->target_id !== null ? self::APPLY : self::DISCARD,
        };
    }

    /**
     * Counters for the summary at the top of the preview (UX-05) and the history (RF-IMP-08).
     *
     * @return array<string, mixed>
     */
    public static function summarize(ImportRun $run): array
    {
        $byAction = array_fill_keys(array_map(fn (ImportRowAction $a) => $a->value, ImportRowAction::cases()), 0);
        $decisions = [self::APPLY => 0, self::NOOP => 0, self::DISCARD => 0, self::FAIL => 0];
        $unresolved = 0;
        $warnings = 0;

        foreach ($run->rows()->get(['id', 'import_run_id', 'row_no', 'action', 'status', 'resolution', 'target_id', 'errors']) as $row) {
            $byAction[$row->action->value]++;
            $decisions[self::decision($row)]++;
            if (in_array($row->action, self::NEEDS_DECISION, true) && $row->resolution === null) {
                $unresolved++;
            }
            foreach ($row->errors ?? [] as $issue) {
                if (is_array($issue) && ($issue['level'] ?? null) === Issue::WARNING) {
                    $warnings++;
                }
            }
        }

        return [
            'total' => array_sum($byAction),
            'actions' => $byAction,
            'decisions' => $decisions,
            'unresolved' => $unresolved,
            'warnings' => $warnings,
        ];
    }

    /** Recompute the summary, keeping file facts (meta) and applied counters. */
    public static function refreshSummary(ImportRun $run): void
    {
        $run->summary = array_merge($run->summary ?? [], self::summarize($run));
        $run->save();
    }
}
