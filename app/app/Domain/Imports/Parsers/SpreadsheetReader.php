<?php

namespace App\Domain\Imports\Parsers;

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Support\Files\ZipContainer;
use Generator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\BaseReader;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Throwable;

/**
 * Safe, memory-bounded reading of the Excel files (SEC-19, spike S0-5):
 *  - the reader type is detected from the CONTENT and must be in the allowed list;
 *  - read-only data mode: no styles, no VBA (the .xlsm has no macros and none are kept);
 *  - formulas are never evaluated: the cached value stored in the file is used;
 *  - rows are loaded in chunks through a read filter (the .xlsm declares ~65 000 rows), so the
 *    memory depends on the chunk size and not on the file;
 *  - B3: an OOXML (zip) file whose entries add up to more than dual.imports.max_uncompressed_mb
 *    once inflated is refused before PhpSpreadsheet opens it (zip bomb).
 *
 * Values are returned as strings; empty cells and empty rows are left out.
 */
final class SpreadsheetReader
{
    /**
     * All non-empty rows of a small file (catalogue, calendar).
     *
     * @param  list<string>  $allowedTypes  PhpSpreadsheet reader types ('Xlsx', 'Xls')
     * @return array<int, array<string, string>> row number => [column letter => value]
     */
    public function read(string $path, array $allowedTypes, int $maxRow, ?string $sheetName = null, ?string $lastColumn = null): array
    {
        return iterator_to_array($this->rows($path, $allowedTypes, $maxRow, $sheetName, $lastColumn, $maxRow), true);
    }

    /**
     * Non-empty rows, loaded $chunk rows at a time. Stops after $maxRow or at the first chunk without data.
     *
     * @param  list<string>  $allowedTypes
     * @return Generator<int, array<string, string>>
     */
    public function rows(string $path, array $allowedTypes, int $maxRow, ?string $sheetName = null, ?string $lastColumn = null, int $chunk = 500): Generator
    {
        self::guardUncompressedSize($path);

        try {
            $type = IOFactory::identify($path, $allowedTypes);
            $names = IOFactory::createReader($type)->listWorksheetNames($path);
        } catch (Throwable) {
            throw new ImportFileRejected('unreadable');
        }

        if ($sheetName !== null && ! in_array($sheetName, $names, true)) {
            throw new ImportFileRejected('missing_sheet', ['sheet' => $sheetName]);
        }
        $sheet = $sheetName ?? ($names[0] ?? null);
        $maxColumn = $lastColumn === null ? null : Coordinate::columnIndexFromString($lastColumn);

        for ($from = 1; $from <= $maxRow; $from += $chunk) {
            $to = min($maxRow, $from + $chunk - 1);
            $rows = $this->loadChunk($path, $type, $sheet, $from, $to, $maxColumn);
            if ($rows === []) {
                return;
            }
            yield from $rows;
        }
    }

    /**
     * Declared number of rows of the first sheet, without loading it.
     *
     * @param  list<string>  $allowedTypes
     */
    public function declaredRows(string $path, array $allowedTypes): int
    {
        self::guardUncompressedSize($path);

        try {
            $reader = IOFactory::createReader(IOFactory::identify($path, $allowedTypes));
            $info = $reader->listWorksheetInfo($path);
        } catch (Throwable) {
            throw new ImportFileRejected('unreadable');
        }

        return (int) ($info[0]['totalRows'] ?? 0);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function loadChunk(string $path, string $type, ?string $sheetName, int $from, int $to, ?int $maxColumn): array
    {
        /** @var BaseReader $reader */
        $reader = IOFactory::createReader($type);
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        $reader->setIncludeCharts(false);
        if ($sheetName !== null) {
            $reader->setLoadSheetsOnly([$sheetName]);
        }
        $reader->setReadFilter(new class($from, $to, $maxColumn) implements IReadFilter
        {
            public function __construct(private readonly int $from, private readonly int $to, private readonly ?int $maxColumn) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                if ($row < $this->from || $row > $this->to) {
                    return false;
                }

                return $this->maxColumn === null || Coordinate::columnIndexFromString($columnAddress) <= $this->maxColumn;
            }
        });

        try {
            $spreadsheet = $reader->load($path);
        } catch (Throwable) {
            throw new ImportFileRejected('unreadable');
        }

        $sheet = $spreadsheet->getSheet(0);
        $rows = [];
        $last = min($to, $sheet->getHighestDataRow());

        if ($last >= $from) {
            foreach ($sheet->getRowIterator($from, $last) as $row) {
                $values = [];
                $cells = $row->getCellIterator();
                $cells->setIterateOnlyExistingCells(true);

                foreach ($cells as $cell) {
                    $value = $cell->getDataType() === DataType::TYPE_FORMULA ? $cell->getOldCalculatedValue() : $cell->getValue();
                    $string = self::stringify($value);
                    if (trim($string) !== '') {
                        $values[$cell->getColumn()] = $string;
                    }
                }

                if ($values !== []) {
                    $rows[$row->getRowIndex()] = $values;
                }
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $rows;
    }

    private static function stringify(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof RichText => $value->getPlainText(),
            is_bool($value) => $value ? '1' : '0',
            is_float($value) && floor($value) === $value && abs($value) < 1e15 => (string) (int) $value,
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /** B3: refuses zip containers that inflate over the configured limit. */
    public static function guardUncompressedSize(string $path): void
    {
        $mb = (int) config('dual.imports.max_uncompressed_mb', 50);
        if (ZipContainer::expandsOver($path, $mb * 1024 * 1024)) {
            throw new ImportFileRejected('too_large_uncompressed', ['mb' => $mb]);
        }
    }
}
