<?php

namespace App\Domain\Imports\Parsers;

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Support\ExcelValue;
use App\Domain\Imports\Support\Issue;
use App\Domain\Imports\Support\ParsedRow;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Shared\Normalizers\Text;

/**
 * listado_informePracticasEspecSinObs-*.xls (spec §7.2, RF-CAL-01..05). A report, read with a
 * state machine: "Espezialitatea: <cycle> - Loe" → "Ikasturtea: 2.GLH" → header row "Ikaslea" →
 * period rows (an empty "Ikaslea" inherits the student of the previous row of the block).
 * "Ordu kop." is ignored (RF-CAL-05). One ParsedRow per period. Never touches the database.
 */
final class CalendarXlsParser
{
    private const BLOCK_PATTERN = '/^Espezialitatea:\s*(.+?)\s*-\s*Loe\b/iu';

    private const COURSE_PATTERN = '/^Ikasturtea:\s*(\S+)/iu';

    private const YEAR_PATTERN = '/^Ikasturtea:\s*(\d{4})$/iu';

    /** Basque weekday headers → PlacementPeriod::WEEKDAYS */
    private const WEEKDAYS = ['al' => 'L', 'ar' => 'M', 'az' => 'X', 'og' => 'J', 'or' => 'V', 'la' => 'S', 'ig' => 'D'];

    public function __construct(private readonly SpreadsheetReader $reader) {}

    public function parse(string $path): ParseResult
    {
        $maxRows = (int) config('dual.imports.max_rows', 5000);
        // A report has ~5 header lines per block: allow some room, but bound the reading (SEC-19).
        $limit = $maxRows * 2;
        if ($this->reader->declaredRows($path, ['Xls']) > $limit) {
            throw new ImportFileRejected('too_many_rows', ['max' => $maxRows]);
        }

        $rows = $this->reader->read($path, ['Xls'], $limit, null, 'Z');

        $year = null;
        $blocks = [];
        $parsed = [];
        $block = null;      // index in $blocks
        $header = null;     // logical name => column
        $student = null;

        foreach ($rows as $rowNo => $cells) {
            $first = Text::squish($cells['A'] ?? '');

            foreach ($cells as $value) {
                if ($year === null && preg_match(self::YEAR_PATTERN, Text::squish($value), $m) === 1) {
                    $year = (int) $m[1];
                }
            }

            if (preg_match(self::BLOCK_PATTERN, $first, $m) === 1) {
                $blocks[] = ['row' => $rowNo, 'cycle_name' => Text::squish($m[1]), 'course' => null, 'periods' => 0];
                $block = array_key_last($blocks);
                $header = null;
                $student = null;

                continue;
            }

            if ($block !== null && preg_match(self::COURSE_PATTERN, $first, $m) === 1 && preg_match('/^\d{4}$/', $m[1]) !== 1) {
                $blocks[$block]['course'] = $m[1];

                continue;
            }

            if (Text::fold($first) === 'ikaslea') {
                $header = $this->header($cells);

                continue;
            }

            if ($block === null) {
                continue; // report title lines
            }

            if ($header === null) {
                if (ExcelValue::date($cells['C'] ?? '') !== null && count($cells) >= 3) {
                    $parsed[] = new ParsedRow($rowNo, $this->blockData($blocks[$block]), [Issue::error('import_calendar.errors.no_header')]);
                }

                continue;
            }

            $get = fn (string $key): string => isset($header[$key]) ? ($cells[$header[$key]] ?? '') : '';

            if (Text::squish($get('starts_on').$get('ends_on').$get('company')) === '') {
                continue; // "Txanda: ...", blank or unknown line
            }

            if (count($parsed) >= $maxRows) {
                throw new ImportFileRejected('too_many_rows', ['max' => $maxRows]);
            }

            $name = Text::squish($get('student'));
            if ($name !== '') {
                $student = $name;
            }

            $parsed[] = $this->period($rowNo, $blocks[$block], $student, $get);
            $blocks[$block]['periods']++;
        }

        if ($blocks === []) {
            throw new ImportFileRejected('not_calendar');
        }

        return new ParseResult($parsed, [
            'year' => $year,
            'blocks' => $blocks,
            'periods' => count($parsed),
            'students' => count(array_unique(array_filter(array_map(fn (ParsedRow $r) => $r->data['student_name'] ?? null, $parsed)))),
        ]);
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, string>
     */
    private function header(array $cells): array
    {
        $map = [];
        $seen = [];
        foreach ($cells as $column => $text) {
            $key = trim((string) preg_replace('/[^a-z0-9 ]+/', '', Text::fold($text)));
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $logical = match (true) {
                $key === 'ikaslea' => 'student',
                $key === 'dei' => 'call_no',
                $key === 'hasiera' => 'starts_on',
                $key === 'amaiera' => 'ends_on',
                $key === 'egunen kop' => 'days',
                isset(self::WEEKDAYS[$key]) => 'day_'.self::WEEKDAYS[$key],
                $key === 'hasi ordua' => $seen[$key] === 1 ? 'slot1_start' : 'slot2_start',
                $key === 'buk ordua' => $seen[$key] === 1 ? 'slot1_end' : 'slot2_end',
                $key === 'txan' => 'rotating',
                $key === 'oe' => 'hours_per_day',
                $key === 'go' => 'total_hours',
                $key === 'enpresa' => 'company',
                default => null,
            };
            if ($logical !== null) {
                $map[$logical] = $column;
            }
        }

        return $map;
    }

    /**
     * @param  array{cycle_name: string, course: string|null}  $block
     * @return array<string, mixed>
     */
    private function blockData(array $block): array
    {
        return ['cycle_name' => $block['cycle_name'], 'course' => $block['course'], 'student_name' => null, 'company_name' => null];
    }

    /**
     * @param  array{cycle_name: string, course: string|null}  $block
     * @param  callable(string): string  $get
     */
    private function period(int $rowNo, array $block, ?string $student, callable $get): ParsedRow
    {
        $issues = [];
        if ($student === null) {
            $issues[] = Issue::error('import_calendar.errors.no_student');
        }

        $date = function (string $key, string $label) use ($get, &$issues): ?string {
            $value = ExcelValue::date($get($key));
            if ($value === false) {
                $issues[] = Issue::error('import_calendar.errors.invalid_date', ['column' => $label, 'value' => Text::squish($get($key))]);

                return null;
            }

            return $value;
        };
        $time = function (string $key) use ($get, &$issues): ?string {
            $value = ExcelValue::time($get($key));
            if ($value === false) {
                $issues[] = Issue::error('import_calendar.errors.invalid_time', ['value' => Text::squish($get($key))]);

                return null;
            }

            return $value;
        };

        $startsOn = $date('starts_on', 'Hasiera');
        $endsOn = $date('ends_on', 'Amaiera');
        if ($startsOn === null || $endsOn === null) {
            if (! Issue::hasErrors($issues)) {
                $issues[] = Issue::error('import_calendar.errors.missing_dates');
            }
        } elseif ($endsOn < $startsOn) {
            $issues[] = Issue::error('import_calendar.errors.dates_inverted');
        }

        $weekdays = [];
        foreach (self::WEEKDAYS as $code) {
            if (ExcelValue::yes($get('day_'.$code))) {
                $weekdays[] = $code;
            }
        }

        $hoursPerDay = ExcelValue::decimal($get('hours_per_day'));
        $totalHours = ExcelValue::integer($get('total_hours'));
        $days = ExcelValue::integer($get('days'));
        $callNo = ExcelValue::integer($get('call_no'));

        return new ParsedRow($rowNo, [
            'cycle_name' => $block['cycle_name'],
            'course' => $block['course'],
            'student_name' => $student,
            'company_name' => ExcelValue::text($get('company')),
            'call_no' => is_int($callNo) ? $callNo : null,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'days' => is_int($days) ? $days : null,
            'weekdays' => $weekdays,
            'slot1_start' => $time('slot1_start'),
            'slot1_end' => $time('slot1_end'),
            'slot2_start' => $time('slot2_start'),
            'slot2_end' => $time('slot2_end'),
            'rotating_shifts' => ExcelValue::yes($get('rotating')),
            'hours_per_day' => is_string($hoursPerDay) ? $hoursPerDay : null,
            'total_hours' => is_int($totalHours) ? $totalHours : null,
        ], $issues);
    }
}
