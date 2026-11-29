<?php

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Domain\Retention\Jobs\BuildReportArchive;
use App\Domain\Retention\Models\ReportArchive;
use App\Domain\Retention\Notifications\ReportArchiveReady;
use App\Livewire\Admin\Retention\Index;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Evaluating;

/*
| E15 · RF-INF-03: ZIP with the reports of a cycle and academic year, built by an encrypted queued
| job that reuses the latest report or generates one, never includes reflections (ADR-0020), stores
| the ZIP on the private disk with an expiry, tells the admin and is downloaded from the admin screen.
*/

beforeEach(function () {
    Storage::fake('documents');
    Storage::fake('archives');
    Notification::fake();
});

/** @return array{0: User, 1: Placement, 2: Placement} admin, placement with a report, placement without */
function archiveSetup(): array
{
    [$tutor, $withReport] = Evaluating::setup();
    $without = Placement::factory()->tutoredBy($tutor)->create([
        'cycle_id' => $withReport->cycle_id, 'academic_year_id' => $withReport->academic_year_id,
    ]);

    $report = Document::factory()->create(['placement_id' => $withReport->id, 'type' => DocumentType::Report, 'path' => $withReport->id.'/r1.pdf', 'version' => 1]);
    Storage::disk('documents')->put($report->path, '%PDF-OLD');
    $latest = Document::factory()->create(['placement_id' => $withReport->id, 'type' => DocumentType::Report, 'path' => $withReport->id.'/r2.pdf', 'version' => 2]);
    Storage::disk('documents')->put($latest->path, '%PDF-LATEST');
    $secret = Document::factory()->create(['placement_id' => $withReport->id, 'type' => DocumentType::ReportWithReflections, 'path' => $withReport->id.'/secret.pdf']);
    Storage::disk('documents')->put($secret->path, '%PDF-REFLECTIONS');
    $signed = Document::factory()->create(['placement_id' => $withReport->id, 'type' => DocumentType::SignedEvaluation, 'path' => $withReport->id.'/signed.pdf']);
    Storage::disk('documents')->put($signed->path, '%PDF-SIGNED');

    return [User::factory()->admin()->create(), $withReport, $without];
}

/** @return array<string, string> name => contents */
function zipEntries(ReportArchive $archive): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'zip-test-');
    file_put_contents($tmp, Storage::disk('archives')->get((string) $archive->path));
    $zip = new ZipArchive;
    $zip->open($tmp);
    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        $entries[$name] = (string) $zip->getFromIndex($i);
    }
    $zip->close();
    unlink($tmp);

    return $entries;
}

it('is an encrypted queued job carrying ids only', function () {
    expect(new BuildReportArchive(1, 2))->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and(array_keys(get_object_vars(new BuildReportArchive(1, 2))))->toContain('archiveId', 'requestedBy');
});

it('queues the ZIP from the admin screen', function () {
    Queue::fake();
    [$admin, $placement] = archiveSetup();

    Livewire::actingAs($admin)->test(Index::class)
        ->set('academicYearId', $placement->academic_year_id)
        ->set('cycleId', $placement->cycle_id)
        ->call('requestArchive')
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $archive = ReportArchive::query()->sole();
    expect($archive->status)->toBe(ReportArchiveStatus::Pending)->and($archive->placements_count)->toBe(2);
    Queue::assertPushed(BuildReportArchive::class, fn (BuildReportArchive $job) => $job->archiveId === $archive->id && $job->requestedBy === $admin->id);
});

it('refuses a cycle/year without placements', function () {
    Queue::fake();
    [$admin, $placement] = archiveSetup();
    $other = Cycle::factory()->create();

    Livewire::actingAs($admin)->test(Index::class)
        ->set('academicYearId', $placement->academic_year_id)
        ->set('cycleId', $other->id)
        ->call('requestArchive')
        ->assertHasErrors('cycleId');

    expect(ReportArchive::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('builds the ZIP: latest report reused, missing one generated, signed ficha, never reflections', function () {
    [$admin, $withReport, $without] = archiveSetup();
    $archive = ReportArchive::factory()->create([
        'academic_year_id' => $withReport->academic_year_id, 'cycle_id' => $withReport->cycle_id, 'requested_by' => $admin->id,
    ]);

    app()->call([new BuildReportArchive($archive->id, $admin->id), 'handle']);

    $archive->refresh();
    expect($archive->status)->toBe(ReportArchiveStatus::Ready)
        ->and($archive->placements_count)->toBe(2)
        ->and($archive->reports_generated)->toBe(1)
        ->and($archive->expires_at->between(now()->addHours(71), now()->addHours(73)))->toBeTrue();
    Storage::disk('archives')->assertExists((string) $archive->path);

    $entries = zipEntries($archive);
    $reports = array_filter($entries, fn ($name) => str_ends_with($name, '-txostena.pdf'), ARRAY_FILTER_USE_KEY);
    expect($reports)->toHaveCount(2)
        ->and(array_values(array_filter($entries, fn ($c) => $c === '%PDF-LATEST')))->toHaveCount(1)
        ->and(in_array('%PDF-OLD', $entries, true))->toBeFalse()
        ->and(in_array('%PDF-REFLECTIONS', $entries, true))->toBeFalse()
        ->and(in_array('%PDF-SIGNED', $entries, true))->toBeTrue();

    // The missing report was generated as a private "report" document (never with reflections).
    $generated = Document::query()->where('placement_id', $without->id)->where('type', DocumentType::Report->value)->sole();
    expect($generated->uploaded_by)->toBe($admin->id);
    expect(Activity::query()->where('event', 'student_report_generated')->where('properties->archive_id', $archive->id)->value('properties')?->get('include_reflections'))->toBeFalse();
    expect(Activity::query()->where('event', 'report_archive_built')->where('subject_id', $archive->id)->exists())->toBeTrue();

    Notification::assertSentTo($admin, ReportArchiveReady::class, fn (ReportArchiveReady $n) => $n->cycle === $withReport->cycle->code && str_contains($n->url, '/admin/retention'));
});

it('marks the archive failed when the requester is no longer an admin', function () {
    [, $placement] = archiveSetup();
    $tutor = User::factory()->tutor()->create();
    $archive = ReportArchive::factory()->create(['academic_year_id' => $placement->academic_year_id, 'cycle_id' => $placement->cycle_id]);

    app()->call([new BuildReportArchive($archive->id, $tutor->id), 'handle']);

    expect($archive->refresh()->status)->toBe(ReportArchiveStatus::Failed);
    Storage::disk('archives')->assertDirectoryEmpty('/');
    Notification::assertNothingSent();
});

it('downloads a ready ZIP for the admin only, audited; 403 when expired or for other roles', function () {
    Storage::disk('archives')->put('a.zip', 'PK-zip');
    $archive = ReportArchive::factory()->ready('a.zip')->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.retention.archives.download', $archive->id))
        ->assertOk()->assertDownload()->assertHeader('Cache-Control', 'no-store, private');
    expect(Activity::query()->where('event', 'report_archive_downloaded')->where('causer_id', $admin->id)->exists())->toBeTrue();

    $this->actingAs(User::factory()->tutor()->create())->get(route('admin.retention.archives.download', $archive->id))->assertForbidden();

    $archive->update(['expires_at' => now()->subMinute()]);
    $this->actingAs($admin)->get(route('admin.retention.archives.download', $archive->id))->assertForbidden();
});

it('prunes expired archives (file and row)', function () {
    Storage::disk('archives')->put('old.zip', 'x');
    Storage::disk('archives')->put('new.zip', 'x');
    $old = ReportArchive::factory()->ready('old.zip')->create(['expires_at' => now()->subHour()]);
    $new = ReportArchive::factory()->ready('new.zip')->create();

    $this->artisan('dual:prune-report-archives')->expectsOutputToContain('Archives deleted: 1')->assertSuccessful();

    expect(ReportArchive::query()->find($old->id))->toBeNull()->and(ReportArchive::query()->find($new->id))->not->toBeNull();
    Storage::disk('archives')->assertMissing('old.zip');
    Storage::disk('archives')->assertExists('new.zip');
});
