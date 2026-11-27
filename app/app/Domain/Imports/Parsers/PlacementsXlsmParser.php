<?php

namespace App\Domain\Imports\Parsers;

use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Support\ExcelValue;
use App\Domain\Imports\Support\Issue;
use App\Domain\Imports\Support\ParsedRow;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Shared\Normalizers\Cif;
use App\Domain\Shared\Normalizers\Dni;
use App\Domain\Shared\Normalizers\PersonName;
use App\Domain\Shared\Normalizers\Text;

/**
 * datosAlumnos-*.xlsm (spec §7.1, RF-IMP-01): sheet ALUMNOS, header in row 1, columns mapped
 * BY NAME. Reading stops at the row whose first value is "</Fin>" or after 2 empty rows.
 * Only format checks happen here; look-ups (aliases, conflicts) are done by BuildPlacementsPreview.
 * Never touches the database.
 */
final class PlacementsXlsmParser
{
    public const SHEET = 'ALUMNOS';

    public const END_MARKER = '</Fin>';

    /** @var list<string> */
    public const REQUIRED_HEADERS = [
        'COD_CENTRO', 'MODALIDAD', 'CURSO_ACADEMICO', 'FECHA_INICIO', 'FECHA_FIN',
        'DNI', 'NOMBRE', 'APELLIDO_1', 'ESPECIALIDAD', 'CIF', 'EMPRESA',
    ];

    /** Columns exploited by the app (SEC-25). Everything else, except the centre constants, goes to raw_import. */
    private const MAPPED = [
        'COD_CENTRO', 'MODALIDAD', 'CURSO_ACADEMICO', 'FECHA_INICIO', 'FECHA_FIN', 'DNI', 'NOMBRE', 'APELLIDO_1',
        'APELLIDO_2', 'SEXO', 'NIVEL', 'ESPECIALIDAD', 'CIF', 'EMPRESA', 'TERRITORIO2', 'ANULADA', 'RENUNCIA', 'BAJA',
        'F_BAJA', 'RAZON_BAJA', 'F_INI_PRAC_FORMEMPRESA', 'F_FIN_PRAC_FORMEMPRESA', 'CIF_FORMEMPRESA',
        'DENOMINACION_FORMEMPRESA', 'HORASTOTALES_FORMEMPRESA',
    ];

    /** Same value on every row (the centre itself): not personal, not useful → not kept. */
    private const DROPPED = ['A', 'CENTRO', 'TITULARIDAD_CENTRO', 'TERRITORIO'];

    private const CONTRACT_TYPES = ['beca' => 'beka', 'contrato' => 'kontratua'];

    private const WITHDRAWAL_FLAGS = ['ANULADA', 'RENUNCIA', 'BAJA'];

    public function __construct(private readonly SpreadsheetReader $reader) {}

    public function parse(string $path): ParseResult
    {
        $maxRows = (int) config('dual.imports.max_rows', 5000);
        $headers = null;
        $parsed = [];
        $previous = 1;
        $end = 'last_row';

        foreach ($this->reader->rows($path, ['Xlsx'], $maxRows + 3, self::SHEET) as $rowNo => $cells) {
            if ($headers === null) {
                $headers = $this->headers($rowNo === 1 ? $cells : []);
                $missing = array_values(array_diff(self::REQUIRED_HEADERS, array_keys($headers)));
                if ($missing !== []) {
                    throw new ImportFileRejected('missing_headers', ['headers' => implode(', ', $missing)]);
                }
                if ($rowNo === 1) {
                    continue;
                }
            }

            if ($rowNo - $previous > 2) { // two (or more) empty rows in between
                $end = 'empty_rows';
                break;
            }
            $previous = $rowNo;

            if (trim((string) reset($cells)) === self::END_MARKER) {
                $end = 'fin_marker';
                break;
            }

            if (count($parsed) >= $maxRows) {
                throw new ImportFileRejected('too_many_rows', ['max' => $maxRows]);
            }

            $values = [];
            foreach ($headers as $header => $column) {
                $values[$header] = $cells[$column] ?? '';
            }

            $parsed[] = $this->row($rowNo, $values);
        }

        if ($headers === null) {
            throw new ImportFileRejected('missing_headers', ['headers' => implode(', ', self::REQUIRED_HEADERS)]);
        }

        return new ParseResult($parsed, ['end' => $end, 'rows' => count($parsed)]);
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, string> header => column letter
     */
    private function headers(array $cells): array
    {
        $headers = [];
        foreach ($cells as $column => $value) {
            $name = strtoupper(Text::squish($value));
            if ($name !== '' && ! isset($headers[$name])) {
                $headers[$name] = $column;
            }
        }

        return $headers;
    }

    /**
     * @param  array<string, string>  $v  header => raw value
     */
    private function row(int $rowNo, array $v): ParsedRow
    {
        $issues = [];
        $get = fn (string $h): string => $v[$h] ?? '';

        // Centre
        $centre = Text::squish($get('COD_CENTRO'));
        $expectedCentre = (string) config('dual.centre_code');
        if ($centre !== $expectedCentre) {
            $issues[] = Issue::error('import_placements.errors.wrong_centre', ['found' => $centre, 'expected' => $expectedCentre]);
        }

        // Contract type
        $modality = Text::fold($get('MODALIDAD'));
        $contractType = self::CONTRACT_TYPES[$modality] ?? null;
        if ($modality !== '' && $contractType === null) {
            $issues[] = Issue::error('import_placements.errors.invalid_contract_type', ['value' => Text::squish($get('MODALIDAD'))]);
        }

        // Academic year
        $year = ExcelValue::integer($get('CURSO_ACADEMICO'));
        if (! is_int($year) || $year < 2000 || $year > 2100) {
            $issues[] = Issue::error('import_placements.errors.invalid_year', ['value' => Text::squish($get('CURSO_ACADEMICO'))]);
            $year = null;
        }

        // Dates
        $startsOn = $this->date($get('FECHA_INICIO'), 'FECHA_INICIO', $issues);
        $endsOn = $this->date($get('FECHA_FIN'), 'FECHA_FIN', $issues);
        if ($startsOn === null || $endsOn === null) {
            $issues[] = Issue::error('import_placements.errors.missing_dates');
        } elseif ($endsOn < $startsOn) {
            $issues[] = Issue::error('import_placements.errors.dates_inverted');
        }

        // Student
        $dni = Dni::normalize($get('DNI'));
        if (preg_match('/^(\d{8}|[XYZ]\d{7})[A-Z]$/', $dni) !== 1) {
            $issues[] = Issue::error('import_placements.errors.invalid_dni');
        } elseif (! Dni::isValid($dni)) {
            $issues[] = $this->strictDni()
                ? Issue::error('import_placements.errors.invalid_dni')
                : Issue::warning('import_placements.warnings.dni_control_letter');
        }

        $firstName = PersonName::clean($get('NOMBRE'));
        $lastName1 = PersonName::clean($get('APELLIDO_1'));
        $lastName2 = ExcelValue::text($get('APELLIDO_2'));
        if ($firstName === '') {
            $issues[] = Issue::error('import_placements.errors.missing_first_name');
        }
        if ($lastName1 === '') {
            $issues[] = Issue::error('import_placements.errors.missing_last_name');
        }

        // Withdrawal (RF-IMP-09)
        $withdrawnFlag = null;
        foreach (self::WITHDRAWAL_FLAGS as $flag) {
            if (ExcelValue::yes($get($flag))) {
                $withdrawnFlag = $flag;
                break;
            }
        }
        $withdrawn = $withdrawnFlag !== null;
        $withdrawnOn = $withdrawn ? $this->date($get('F_BAJA'), 'F_BAJA', $issues) : null;
        $withdrawalReason = $withdrawn ? (ExcelValue::text($get('RAZON_BAJA')) ?? $withdrawnFlag) : null;
        if ($withdrawn && $withdrawnOn === null) {
            $issues[] = Issue::warning('import_placements.warnings.withdrawal_without_date');
        }

        // Cycle
        $cycleName = Text::squish($get('ESPECIALIDAD'));
        if ($cycleName === '') {
            $issues[] = Issue::error('import_placements.errors.missing_cycle');
        }

        // Company
        $cif = Cif::isEmpty($get('CIF')) ? null : Cif::normalize($get('CIF'));
        $companyName = ExcelValue::text($get('EMPRESA'));
        if ($cif === null) {
            if (! $withdrawn) {
                $issues[] = Issue::error('import_placements.errors.missing_company');
            }
        } elseif (! Cif::isValid($cif)) {
            $issues[] = Issue::error('import_placements.errors.invalid_cif', ['cif' => $cif]);
        } elseif ($companyName === null) {
            $issues[] = Issue::error('import_placements.errors.missing_company_name');
        }

        // Previous company placement (*_FORMEMPRESA): "0" = none
        $priorCif = Cif::isEmpty($get('CIF_FORMEMPRESA')) ? null : Cif::normalize($get('CIF_FORMEMPRESA'));
        $priorHours = ExcelValue::integer($get('HORASTOTALES_FORMEMPRESA'));

        return new ParsedRow($rowNo, [
            'centre_code' => $centre,
            'contract_type' => $contractType,
            'start_year' => $year,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'dni' => $dni,
            'first_name' => $firstName,
            'last_name_1' => $lastName1,
            'last_name_2' => $lastName2,
            'sex' => ExcelValue::text($get('SEXO')),
            'level' => ExcelValue::text($get('NIVEL')),
            'cycle_name' => $cycleName,
            'cif' => $cif,
            'company_name' => $companyName,
            'territory' => ExcelValue::text($get('TERRITORIO2')),
            'withdrawn' => $withdrawn,
            'withdrawn_on' => $withdrawnOn,
            'withdrawal_reason' => $withdrawalReason,
            'prior_company_cif' => $priorCif,
            'prior_company_name' => ExcelValue::text($get('DENOMINACION_FORMEMPRESA')),
            'prior_starts_on' => $this->date($get('F_INI_PRAC_FORMEMPRESA'), 'F_INI_PRAC_FORMEMPRESA', $issues),
            'prior_ends_on' => $this->date($get('F_FIN_PRAC_FORMEMPRESA'), 'F_FIN_PRAC_FORMEMPRESA', $issues),
            'prior_hours' => is_int($priorHours) && $priorHours > 0 ? $priorHours : null,
            'raw_import' => $this->raw($v),
        ], $issues);
    }

    /**
     * @param  list<array{level: string, key: string, params: array<string, scalar|null>}>  $issues
     */
    private function date(string $raw, string $column, array &$issues): ?string
    {
        $date = ExcelValue::date($raw);
        if ($date === false) {
            $issues[] = Issue::error('import_placements.errors.invalid_date', ['column' => $column, 'value' => Text::squish($raw)]);

            return null;
        }

        return $date;
    }

    /**
     * @param  array<string, string>  $v
     * @return array<string, string>
     */
    private function raw(array $v): array
    {
        $raw = [];
        foreach ($v as $header => $value) {
            if (in_array($header, self::MAPPED, true) || in_array($header, self::DROPPED, true)) {
                continue;
            }
            $value = Text::squish($value);
            if ($value !== '') {
                $raw[$header] = $value;
            }
        }

        return $raw;
    }

    /** The control letter is always checked in production; it can be relaxed elsewhere for the anonymised fixtures. */
    private function strictDni(): bool
    {
        return app()->isProduction() || (bool) config('dual.imports.strict_dni', true);
    }
}
