<?php

namespace App\Domain\Imports\Preview;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Imports\Support\ParsedRow;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Imports\Support\RowVerdict;

/**
 * Preview of the IE catalogue of one cycle (RF-CAT-02): new, changed, unchanged and missing modules/IE.
 * Missing ones become "deactivate" rows (never deleted). Key: cycle + module number + IE number.
 */
final class BuildOutcomesPreview
{
    /** Row numbers above this are generated (deactivations), not lines of the file. */
    public const GENERATED_OFFSET = 1_000_000;

    public function __invoke(ImportRun $run, ParseResult $result): void
    {
        $modules = Module::query()->where('cycle_id', (int) $run->cycle_id)->with('learningOutcomes')->get()->keyBy('number');

        $verdicts = [];
        $seenModules = [];
        $seenOutcomes = [];

        foreach ($result->rows as $row) {
            $verdicts[] = $this->evaluate($row, $modules->all(), $seenModules, $seenOutcomes);
        }

        // Missing in the file → deactivate (only the ones still active).
        $generated = self::GENERATED_OFFSET;
        foreach ($modules as $number => $module) {
            if (! isset($seenModules[$number]) && $module->active) {
                $verdicts[] = new RowVerdict(++$generated, ImportRowAction::Deactivate, [
                    'data' => ['type' => 'module', 'number' => $module->number, 'name' => $module->name],
                    'module_id' => $module->id,
                    'generated' => true,
                ]);
            }
            foreach ($module->learningOutcomes as $outcome) {
                if (! isset($seenOutcomes[$number][$outcome->number]) && $outcome->active) {
                    $verdicts[] = new RowVerdict(++$generated, ImportRowAction::Deactivate, [
                        'data' => ['type' => 'outcome', 'module_number' => $module->number, 'number' => $outcome->number, 'text' => $outcome->text_eu],
                        'outcome_id' => $outcome->id,
                        'generated' => true,
                    ]);
                }
            }
        }

        ImportRows::write($run, $verdicts);
    }

    /**
     * @param  array<int, Module>  $modules
     * @param  array<int, true>  $seenModules
     * @param  array<int, array<int, true>>  $seenOutcomes
     */
    private function evaluate(ParsedRow $row, array $modules, array &$seenModules, array &$seenOutcomes): RowVerdict
    {
        $data = $row->data;
        $payload = ['data' => $data];

        if ($row->hasErrors()) {
            return new RowVerdict($row->rowNo, ImportRowAction::Error, $payload, $row->issues);
        }

        if ($data['type'] === 'module') {
            $seenModules[(int) $data['number']] = true;
            $module = $modules[$data['number']] ?? null;
            if ($module === null) {
                return new RowVerdict($row->rowNo, ImportRowAction::Create, $payload, $row->issues);
            }
            $payload['module_id'] = $module->id;
            $payload['old'] = $module->name;
            $payload['was_active'] = $module->active;

            $same = $module->name === $data['name'] && $module->active;

            return new RowVerdict($row->rowNo, $same ? ImportRowAction::Unchanged : ImportRowAction::Update, $payload, $row->issues, Module::class, $module->id);
        }

        $seenOutcomes[(int) $data['module_number']][(int) $data['number']] = true;
        /** @var LearningOutcome|null $outcome */
        $outcome = ($modules[$data['module_number']] ?? null)?->learningOutcomes->firstWhere('number', $data['number']);
        if ($outcome === null) {
            return new RowVerdict($row->rowNo, ImportRowAction::Create, $payload, $row->issues);
        }
        $payload['outcome_id'] = $outcome->id;
        $payload['old'] = $outcome->text_eu;
        $payload['was_active'] = $outcome->active;

        $same = $outcome->text_eu === $data['text'] && $outcome->active;

        return new RowVerdict($row->rowNo, $same ? ImportRowAction::Unchanged : ImportRowAction::Update, $payload, $row->issues, LearningOutcome::class, $outcome->id);
    }
}
