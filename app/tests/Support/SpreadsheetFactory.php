<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Builds synthetic Excel files for edge cases (plan §11: headers in another order,
 * missing </Fin>, BIFF with empty blocks, "MOD5_" without a space...).
 */
final class SpreadsheetFactory
{
    /**
     * @param  list<list<string|int|float|null>>|array<int, list<string|int|float|null>>  $rows  row arrays from column A; keys = row numbers (1-based) when not a list
     */
    public static function xlsx(array $rows, string $sheet = 'Hoja 1', string $extension = 'xlsx'): string
    {
        return self::write($rows, $sheet, 'Xlsx', $extension);
    }

    /**
     * @param  list<list<string|int|float|null>>|array<int, list<string|int|float|null>>  $rows
     */
    public static function xls(array $rows, string $sheet = 'listadosCabecera'): string
    {
        return self::write($rows, $sheet, 'Xls', 'xls');
    }

    /**
     * @param  array<int, list<string|int|float|null>>  $rows
     */
    private static function write(array $rows, string $sheetName, string $writerType, string $extension): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetName);

        $isList = array_is_list($rows);
        foreach ($rows as $key => $values) {
            $rowNo = $isList ? $key + 1 : $key;
            foreach (array_values($values) as $col => $value) {
                if ($value !== null) {
                    $sheet->setCellValueExplicit([$col + 1, $rowNo], (string) $value, DataType::TYPE_STRING);
                }
            }
        }

        $dir = sys_get_temp_dir().'/dual-tests';
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $path = $dir.'/'.bin2hex(random_bytes(8)).'.'.$extension;
        IOFactory::createWriter($spreadsheet, $writerType)->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    /**
     * Copy of the .xlsm fixture with valid DNI control letters (the anonymised fixture has invalid ones),
     * optional overrides per data row (2..6) as [HEADER => value], and extra rows.
     *
     * @param  array<int, array<string, string>>  $overrides
     * @param  list<array<string, string>>  $extraRows
     */
    public static function placementsFixture(array $overrides = [], array $extraRows = [], bool $fixDni = true): string
    {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $book = $reader->load(base_path('tests/Fixtures/datosAlumnos-motza.xlsm'));
        $sheet = $book->getSheetByNameOrThrow('ALUMNOS');

        $headers = [];
        foreach ($sheet->getRowIterator(1, 1) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $headers[(string) $cell->getValue()] = $cell->getColumn();
            }
        }

        $valid = ['11111111H', '22222222J', '33333333P', '44444444A', '55555555K'];
        if ($fixDni) {
            foreach ($valid as $i => $dni) {
                $sheet->setCellValueExplicit($headers['DNI'].($i + 2), $dni, DataType::TYPE_STRING);
            }
        }

        foreach ($overrides as $rowNo => $values) {
            foreach ($values as $header => $value) {
                $sheet->setCellValueExplicit($headers[$header].$rowNo, $value, DataType::TYPE_STRING);
            }
        }

        $next = 7;
        if ($extraRows !== []) {
            $sheet->setCellValue('A8', null);
            foreach ($extraRows as $values) {
                foreach ($values as $header => $value) {
                    $sheet->setCellValueExplicit($headers[$header].$next, $value, DataType::TYPE_STRING);
                }
                $next++;
            }
            $sheet->setCellValueExplicit('A'.$next, '</Fin>', DataType::TYPE_STRING);
        }

        $dir = sys_get_temp_dir().'/dual-tests';
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $path = $dir.'/'.bin2hex(random_bytes(8)).'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        $book->disconnectWorksheets();

        return $path;
    }
}
