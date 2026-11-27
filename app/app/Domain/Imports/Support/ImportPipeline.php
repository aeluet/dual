<?php

namespace App\Domain\Imports\Support;

use App\Domain\Imports\Apply\ApplyCalendarImport;
use App\Domain\Imports\Apply\ApplyOutcomesImport;
use App\Domain\Imports\Apply\ApplyPlacementsImport;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Parsers\CalendarXlsParser;
use App\Domain\Imports\Parsers\OutcomesXlsxParser;
use App\Domain\Imports\Parsers\PlacementsXlsmParser;
use App\Domain\Imports\Preview\BuildCalendarPreview;
use App\Domain\Imports\Preview\BuildOutcomesPreview;
use App\Domain\Imports\Preview\BuildPlacementsPreview;
use Illuminate\Contracts\Container\Container;

/**
 * The three import kinds behind one entry point (ADR-06): parse → preview → apply.
 */
final class ImportPipeline
{
    /** File extensions accepted at upload (SEC-17) and PhpSpreadsheet reader types checked on the content. */
    public const FILES = [
        'placements' => ['extensions' => ['xlsm', 'xlsx'], 'readers' => ['Xlsx']],
        'calendar' => ['extensions' => ['xls'], 'readers' => ['Xls']],
        'outcomes' => ['extensions' => ['xlsx'], 'readers' => ['Xlsx']],
    ];

    public function __construct(private readonly Container $container) {}

    public function parse(ImportKind $kind, string $path): ParseResult
    {
        return match ($kind) {
            ImportKind::Placements => $this->container->make(PlacementsXlsmParser::class)->parse($path),
            ImportKind::Calendar => $this->container->make(CalendarXlsParser::class)->parse($path),
            ImportKind::Outcomes => $this->container->make(OutcomesXlsxParser::class)->parse($path),
        };
    }

    public function preview(ImportRun $run, ParseResult $result): void
    {
        match ($run->kind) {
            ImportKind::Placements => ($this->container->make(BuildPlacementsPreview::class))($run, $result),
            ImportKind::Calendar => ($this->container->make(BuildCalendarPreview::class))($run, $result),
            ImportKind::Outcomes => ($this->container->make(BuildOutcomesPreview::class))($run, $result),
        };
    }

    /** Re-evaluate stored rows (after a cycle alias was created from the preview). */
    public function refresh(ImportRun $run): void
    {
        match ($run->kind) {
            ImportKind::Placements => $this->container->make(BuildPlacementsPreview::class)->refresh($run),
            ImportKind::Calendar => $this->container->make(BuildCalendarPreview::class)->refresh($run),
            ImportKind::Outcomes => null,
        };
        ImportRows::refreshSummary($run);
    }

    /**
     * @return array<string, int>
     */
    public function apply(ImportRun $run): array
    {
        return match ($run->kind) {
            ImportKind::Placements => ($this->container->make(ApplyPlacementsImport::class))($run),
            ImportKind::Calendar => ($this->container->make(ApplyCalendarImport::class))($run),
            ImportKind::Outcomes => ($this->container->make(ApplyOutcomesImport::class))($run),
        };
    }
}
