<?php

namespace App\Domain\Exports\Jobs;

use App\Domain\Exports\Actions\AuditExport;
use App\Domain\Exports\Enums\ExportStatus;
use App\Domain\Exports\Models\DataExport;
use App\Domain\Exports\Notifications\ExportReady;
use App\Domain\Exports\Support\ExportFactory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * E16 (ADR-0021): writes the Excel of a DataExport to the private "exports" disk, sets its expiry
 * (config('dual.exports.ttl_hours')) and tells the requester (queued, encrypted, minimal mail).
 *
 * Only the export id travels through the queue (encrypted anyway, SEC-20). The requester's
 * permission is checked again when the job runs; headings are in the requester's language.
 * The stored name is a random UUID; the download name carries no personal data.
 */
final class GenerateExport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public readonly int $exportId) {}

    public function handle(ExportFactory $factory, AuditExport $audit): void
    {
        $export = DataExport::query()->with('user')->find($this->exportId);
        if ($export === null || $export->status !== ExportStatus::Pending) {
            return;
        }

        /** @var User $user */
        $user = $export->user;
        $filters = $export->filters ?? [];
        if (! $user->active || ! $user->can('create', DataExport::class)) {
            $export->forceFill(['status' => ExportStatus::Failed, 'finished_at' => CarbonImmutable::now()])->save();
            $audit('export_denied', $user, $export->kind, $filters, $export);

            return;
        }

        $previous = App::getLocale();
        App::setLocale(in_array($user->locale, ['eu', 'es'], true) ? $user->locale : (string) config('app.locale'));

        try {
            $sheet = $factory->make($export->kind, $user, $filters);
            $path = 'xlsx/'.Str::uuid()->toString().'.xlsx';
            Excel::store($sheet, $path, $export->disk, ExcelType::XLSX);
            $rows = self::rowCount($sheet);
            $now = CarbonImmutable::now();

            $export->forceFill([
                'status' => ExportStatus::Ready,
                'path' => $path,
                'file_name' => $export->kind->fileName($export->created_at->format('Ymd-His')),
                'rows' => $rows,
                'finished_at' => $now,
                'expires_at' => $now->addHours((int) config('dual.exports.ttl_hours', 72)),
            ])->save();

            $audit('export_generated', $user, $export->kind, $filters, $export, $rows);

            $user->notify((new ExportReady(
                kind: $export->kind->label(),
                expiresAt: format_datetime($export->expires_at),
                url: route('admin.exports.index'),
            ))->locale(App::getLocale()));
        } finally {
            App::setLocale($previous);
        }
    }

    public function failed(?Throwable $e): void
    {
        $export = DataExport::query()->with('user')->find($this->exportId);
        if ($export === null) {
            return;
        }
        $export->forceFill(['status' => ExportStatus::Failed, 'finished_at' => CarbonImmutable::now()])->save();
        app(AuditExport::class)('export_failed', $export->user, $export->kind, $export->filters ?? [], $export);
    }

    private static function rowCount(object $sheet): int
    {
        if (method_exists($sheet, 'collection')) {
            return $sheet->collection()->count();
        }

        return method_exists($sheet, 'array') ? count($sheet->array()) : 0;
    }
}
