<?php

namespace App\Domain\Imports\Parsers;

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Support\Issue;
use App\Domain\Imports\Support\ParsedRow;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Shared\Normalizers\Text;

/**
 * IE_Ziklo_<CODE>.xlsx (spec §7.3, RF-CAT-01/06): first sheet, column A only, row 1 ignored.
 *   "MOD 1_NAME" / "MOD5_NAME" → module; "IE1. text" / "IE5.text" → IE of the current module.
 * Rows: data.type = module {number, name} | outcome {module_number, number, text}.
 * Never touches the database.
 */
final class OutcomesXlsxParser
{
    public const MODULE_PATTERN = '/^MOD\s*(\d+)(?:\.0+)?\s*_\s*(.+)$/iu';

    public const OUTCOME_PATTERN = '/^IE\s*(\d+)(?:\.0+)?\s*\.\s*(.+)$/iu';

    public function __construct(private readonly SpreadsheetReader $reader) {}

    public function parse(string $path): ParseResult
    {
        $maxRows = (int) config('dual.imports.max_rows', 5000);
        $rows = $this->reader->read($path, ['Xlsx'], $maxRows + 2, null, 'A');

        if (max(array_keys($rows) ?: [0]) > $maxRows) {
            throw new ImportFileRejected('too_many_rows', ['max' => $maxRows]);
        }

        $parsed = [];
        $ignored = [];
        $currentModule = null;
        $seenModules = [];
        $seenOutcomes = [];
        $moduleCount = 0;
        $outcomeCount = 0;

        foreach ($rows as $rowNo => $cells) {
            if ($rowNo === 1) {
                continue; // title row
            }

            $line = Text::squish($cells['A'] ?? '');
            if ($line === '') {
                continue;
            }

            if (preg_match(self::MODULE_PATTERN, $line, $m) === 1) {
                $number = (int) $m[1];
                $issues = [];
                if (isset($seenModules[$number])) {
                    $issues[] = Issue::error('catalog.import.errors.duplicate_module', ['number' => $number, 'row' => $seenModules[$number]]);
                } else {
                    $seenModules[$number] = $rowNo;
                    $moduleCount++;
                }
                $currentModule = $number;
                $parsed[] = new ParsedRow($rowNo, ['type' => 'module', 'number' => $number, 'name' => Text::squish($m[2])], $issues);

                continue;
            }

            if (preg_match(self::OUTCOME_PATTERN, $line, $m) === 1) {
                $number = (int) $m[1];
                $issues = [];
                if ($currentModule === null) {
                    $issues[] = Issue::error('catalog.import.errors.outcome_without_module');
                } elseif (isset($seenOutcomes[$currentModule][$number])) {
                    $issues[] = Issue::error('catalog.import.errors.duplicate_outcome', ['number' => $number, 'row' => $seenOutcomes[$currentModule][$number]]);
                } else {
                    $seenOutcomes[$currentModule][$number] = $rowNo;
                    $outcomeCount++;
                }
                $parsed[] = new ParsedRow($rowNo, [
                    'type' => 'outcome',
                    'module_number' => $currentModule,
                    'number' => $number,
                    'text' => Text::squish($m[2]),
                ], $issues);

                continue;
            }

            $ignored[] = $rowNo;
        }

        if ($moduleCount === 0) {
            throw new ImportFileRejected('no_modules');
        }

        return new ParseResult($parsed, [
            'modules' => $moduleCount,
            'outcomes' => $outcomeCount,
            'ignored_lines' => $ignored,
        ]);
    }
}
