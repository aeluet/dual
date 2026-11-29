<?php

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Exports\Actions\RequestExport;
use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Enums\ExportStatus;
use App\Domain\Exports\Jobs\GenerateExport;
use App\Domain\Exports\Models\DataExport;
use App\Domain\Exports\Notifications\ExportReady;
use App\Domain\Exports\Sheets\CycleStatusExport;
use App\Domain\Exports\Sheets\TutorWorkloadExport;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Admin\Exports\Index as ExportsIndex;
use App\Livewire\Placements\Index as PlacementsIndex;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Psr\Log\LoggerInterface;
use Spatie\Activitylog\Models\Activity;

/*
| E16 · bulk Excel exports for the admin (ADR-0021).
*/
beforeEach(function () {
    Storage::fake('exports');
    Notification::fake();
});

function exportSheet(DataExport $export): Worksheet
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, Storage::disk('exports')->get((string) $export->path));
    $sheet = IOFactory::load($path)->getActiveSheet();
    unlink($path);

    return $sheet;
}

/** @return array<string, list<string>> rows keyed by their first cell */
function exportRows(Worksheet $sheet): array
{
    $rows = [];
    foreach ($sheet->toArray() as $i => $row) {
        $rows[$i === 0 ? '__head' : (string) $row[0]] = array_map(fn ($v) => (string) $v, $row);
    }

    return $rows;
}

it('generates the tutor workload in the queue, stores it privately with an expiry and tells the admin', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->tutor()->create(['name' => 'Miren Tutorea']);
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    Placement::factory()->create(); // without tutor
    $overdue = $placement->tasks()->pending()->count();
    $this->travelTo(CarbonImmutable::parse($placement->ends_on)->addYear());

    Livewire::actingAs($admin)->test(ExportsIndex::class)
        ->call('request', 'tutor_workload')
        ->assertDispatched('announce');

    $export = DataExport::query()->sole();
    expect($export->status)->toBe(ExportStatus::Ready)
        ->and($export->kind)->toBe(ExportKind::TutorWorkload)
        ->and($export->path)->toStartWith('xlsx/')
        ->and($export->file_name)->toStartWith('tutoreen-karga-')
        ->and($export->expires_at->diffInHours($export->finished_at, true))->toEqual(72.0);
    Storage::disk('exports')->assertExists((string) $export->path);

    $rows = exportRows(exportSheet($export));
    expect($rows['__head'][0])->toBe(__('exports.columns.tutor'))
        ->and($rows['Miren Tutorea'][2])->toBe('1')                 // placements
        ->and($rows[__('exports.no_tutor')][2])->toBe('1');
    $statusColumn = array_search($placement->fresh()->status->value, TutorWorkloadExport::COLUMNS, true);
    expect($rows['Miren Tutorea'][$statusColumn])->toBe('1')
        ->and((int) $rows['Miren Tutorea'][11])->toBe($placement->fresh()->status->value === 'cerrado' ? 0 : $overdue);

    Notification::assertSentTo($admin, ExportReady::class, function (ExportReady $n) use ($admin) {
        $mail = $n->toMail($admin);

        return $n instanceof ShouldQueue && $n instanceof ShouldBeEncrypted
            && $mail->actionUrl === route('admin.exports.index')
            && $mail->attachments === [];
    });
});

it('summarises tasks, follow-ups and evaluations per cycle', function () {
    $admin = User::factory()->admin()->create();
    $cycle = Cycle::factory()->create(['code' => 'WAG']);
    $a = Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create(['cycle_id' => $cycle->id]);
    $b = Placement::factory()->create(['cycle_id' => $cycle->id]);
    Task::factory()->create(['placement_id' => $b->id, 'type' => TaskType::Instructor, 'due_on' => now()->subDays(3)->toDateString()]);
    FollowUp::factory()->create(['placement_id' => $b->id, 'sequence' => 2]);
    Evaluation::factory()->create(['placement_id' => $a->id]);

    Livewire::actingAs($admin)->test(ExportsIndex::class)->set('year', '')->call('request', 'cycle_status');

    $rows = exportRows(exportSheet(DataExport::query()->sole()));
    $col = array_flip(CycleStatusExport::COLUMNS);
    $wag = $rows['WAG'];

    expect($wag[$col['placements']])->toBe('2')
        ->and((int) $wag[$col['tasks_overdue']])->toBeGreaterThanOrEqual(1)
        ->and((int) $wag[$col['tasks_pending']])->toBe(Task::query()->pending()->count())
        ->and($wag[$col['follow_ups_open']])->toBe((string) FollowUp::query()->where('status', 'open')->count())
        ->and($wag[$col['evaluations_draft']])->toBe('1')
        ->and($wag[$col['evaluations_none']])->toBe('1');
});

it('never writes a formula in the bulk exports (formula injection)', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->tutor()->create(['name' => '=HYPERLINK("http://evil.example","klik")']);
    Placement::factory()->tutoredBy($tutor)->create();

    Livewire::actingAs($admin)->test(ExportsIndex::class)->call('request', 'tutor_workload');
    $sheet = exportSheet(DataExport::query()->sole());

    $cell = collect(range(2, $sheet->getHighestRow()))
        ->map(fn (int $r) => $sheet->getCell('A'.$r))
        ->first(fn ($c) => str_contains((string) $c->getValue(), 'HYPERLINK'));
    expect($cell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and((string) $cell->getValue())->toStartWith("'=HYPERLINK");
});

it('audits every export in the activity log and the security log, without filter values', function () {
    $admin = User::factory()->admin()->create();
    $security = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('channel')->andReturn($security);

    Livewire::actingAs($admin)->test(ExportsIndex::class)->call('request', 'cycle_status');
    $export = DataExport::query()->sole();
    $this->actingAs($admin)->get(route('admin.exports.download', $export->id))->assertOk();

    expect(Activity::query()->where('log_name', 'exports')->pluck('event')->all())
        ->toBe(['export_requested', 'export_generated', 'export_downloaded']);
    foreach (['export_requested', 'export_generated', 'export_downloaded'] as $event) {
        $security->shouldHaveReceived('info')->with($event, Mockery::on(
            fn (array $c): bool => $c['export_id'] === $export->id && $c['kind'] === 'cycle_status' && ! in_array('12345678Z', $c, true),
        ))->once();
    }
});

it('keeps the filters encrypted at rest (a search may hold a DNI)', function () {
    $admin = User::factory()->admin()->create();
    Queue::fake();

    app(RequestExport::class)($admin, ExportKind::Placements, ['search' => '12345678Z']);

    expect((string) DB::table('data_exports')->value('filters'))->not->toContain('12345678Z')
        ->and(DataExport::query()->sole()->filters)->toBe(['search' => '12345678Z']);
    Queue::assertPushed(GenerateExport::class, fn ($job) => $job instanceof ShouldBeEncrypted);
});

it('downloads the filtered list at once when it is small, and queues it when it is large', function () {
    $admin = User::factory()->admin()->create();
    Placement::factory()->count(3)->create();

    Livewire::actingAs($admin)->test(PlacementsIndex::class)->call('export')->assertFileDownloaded();
    expect(DataExport::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'export_downloaded')->count())->toBe(1);

    config(['dual.exports.sync_max_rows' => 2]);
    Livewire::actingAs($admin)->test(PlacementsIndex::class)->call('export')->assertDispatched('announce');

    $export = DataExport::query()->sole();
    expect($export->kind)->toBe(ExportKind::Placements)->and($export->status)->toBe(ExportStatus::Ready)
        ->and($export->rows)->toBe(3);
    $head = exportRows(exportSheet($export))['__head'];
    expect($head)->not->toContain('DNI')->and(implode(' ', $head))->not->toContain(__('students.export.columns.student').' DNI');
});

it('lets only the requester download a ready, unexpired export', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    Livewire::actingAs($admin)->test(ExportsIndex::class)->call('request', 'cycle_status');
    $export = DataExport::query()->sole();

    $this->actingAs($other)->get(route('admin.exports.download', $export->id))->assertNotFound();
    $this->actingAs(User::factory()->tutor()->create())->get(route('admin.exports.download', $export->id))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.exports.download', $export->id))->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->travel(73)->hours();
    $this->actingAs($admin)->get(route('admin.exports.download', $export->id))->assertForbidden();
});

it('deletes the expired files (dual:purge-exports)', function () {
    $admin = User::factory()->admin()->create();
    Livewire::actingAs($admin)->test(ExportsIndex::class)->call('request', 'cycle_status');
    $export = DataExport::query()->sole();
    $path = (string) $export->path;

    $this->artisan('dual:purge-exports')->assertSuccessful();
    Storage::disk('exports')->assertExists($path);

    $this->travel(73)->hours();
    $this->artisan('dual:purge-exports')->expectsOutputToContain('1')->assertSuccessful();

    Storage::disk('exports')->assertMissing($path);
    expect($export->fresh()->status)->toBe(ExportStatus::Expired)->and($export->fresh()->path)->toBeNull();
});

it('checks the permission again when the job runs', function () {
    $admin = User::factory()->admin()->create();
    Queue::fake();
    $export = app(RequestExport::class)($admin, ExportKind::TutorWorkload, []);
    $admin->forceFill(['active' => false])->save();

    app()->call([new GenerateExport($export->id), 'handle']);

    expect($export->fresh()->status)->toBe(ExportStatus::Failed)->and($export->fresh()->path)->toBeNull();
    Notification::assertNothingSent();
});

it('applies the role matrix to the exports screen and actions', function (string $role, int $status) {
    $user = match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };

    $this->actingAs($user)->get(route('admin.exports.index'))->assertStatus($status);
    expect($user->can('create', DataExport::class))->toBe($status === 200);
})->with([
    ['admin', 200],
    ['tutor', 403],
    ['student', 403],
]);

it('refuses the export actions to a tutor even through Livewire', function () {
    $tutor = User::factory()->tutor()->create();

    Livewire::actingAs($tutor)->test(ExportsIndex::class)->assertForbidden();
    expect(DataExport::query()->count())->toBe(0);
});
