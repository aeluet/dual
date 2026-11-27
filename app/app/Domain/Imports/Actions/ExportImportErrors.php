<?php

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\Issue;

/**
 * CSV of the rows with errors (RF-IMP-08), so the admin can fix the Excel: row number, who/what,
 * and the messages in the current language. No DNI (SEC-25). Cells are protected against CSV formula injection.
 */
final class ExportImportErrors
{
    public function __invoke(ImportRun $run): string
    {
        $out = fopen('php://temp', 'r+');
        assert($out !== false);
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

        fputcsv($out, [
            (string) __('imports.preview.csv.row'),
            (string) __('imports.preview.csv.item'),
            (string) __('imports.preview.csv.problems'),
        ], ';', '"', '');

        foreach ($run->rows()->where('action', ImportRowAction::Error)->get() as $row) {
            $messages = array_map(
                fn (array $issue): string => Issue::message($issue),
                array_values(array_filter($row->errors ?? [], 'is_array')),
            );

            fputcsv($out, array_map([self::class, 'safe'], [
                (string) $row->row_no,
                self::label($row->payload),
                implode(' | ', $messages),
            ]), ';', '"', '');
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function label(array $payload): string
    {
        $data = $payload['data'] ?? [];

        return match (true) {
            isset($payload['display']['name']) => (string) $payload['display']['name'],
            isset($data['student_name']) => (string) $data['student_name'],
            ($data['type'] ?? null) === 'module' => 'MOD '.($data['number'] ?? '').' · '.($data['name'] ?? ''),
            ($data['type'] ?? null) === 'outcome' => 'MOD '.($data['module_number'] ?? '?').' · IE '.($data['number'] ?? ''),
            default => (string) ($data['cycle_name'] ?? ''),
        };
    }

    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
