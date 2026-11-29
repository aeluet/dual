<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Retention\Models\PurgeRun;
use App\Domain\Retention\Models\ReportArchive;
use App\Livewire\Admin\Retention\Index;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| E15 · authorisation matrix (SEC-10, spec §3): retention screen, report ZIPs (RF-INF-03) and the
| student data export (SEC-28) are admin only. Rows: [role, own?, allowed]. "own" = the tutor
| tutors the student / it is the student themself.
*/

function retentionActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

/** A placement owned (or not) by the actor. */
function retentionPlacement(User $user, string $role, bool $own): Placement
{
    return match (true) {
        $own && $role === 'tutor' => Placement::factory()->tutoredBy($user)->create(),
        $own && $role === 'student' => Placement::factory()->forStudentUser($user)->create(),
        default => Placement::factory()->create(),
    };
}

dataset('retention_matrix', [
    'admin' => ['admin', false, true],
    'tutor own' => ['tutor', true, false],
    'tutor other' => ['tutor', false, false],
    'student own' => ['student', true, false],
    'student other' => ['student', false, false],
]);

it('policy: export the student data', function (string $role, bool $own, bool $allowed) {
    $user = retentionActor($role);
    $placement = retentionPlacement($user, $role, $own);

    expect($user->can('export', Student::query()->findOrFail($placement->student_id)))->toBe($allowed);
})->with('retention_matrix');

it('policy: retention screen and report ZIPs', function (string $role, bool $own, bool $allowed) {
    $user = retentionActor($role);
    Storage::fake('archives');
    $archive = ReportArchive::factory()->ready()->create();

    expect($user->can('viewAny', PurgeRun::class))->toBe($allowed)
        ->and($user->can('viewAny', ReportArchive::class))->toBe($allowed)
        ->and($user->can('create', ReportArchive::class))->toBe($allowed)
        ->and($user->can('download', $archive))->toBe($allowed);
})->with('retention_matrix');

it('HTTP: student data export', function (string $role, bool $own, bool $allowed) {
    Storage::fake('documents');
    $user = retentionActor($role);
    $placement = retentionPlacement($user, $role, $own);

    $response = $this->actingAs($user)->post(route('admin.retention.students.export', $placement->student_id), ['format' => 'json']);

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with('retention_matrix');

it('HTTP: retention screen and ZIP download', function (string $role, bool $own, bool $allowed) {
    Storage::fake('archives');
    Storage::disk('archives')->put('z.zip', 'PK');
    $user = retentionActor($role);
    $archive = ReportArchive::factory()->ready('z.zip')->create();

    $screen = $this->actingAs($user)->get(route('admin.retention.index'));
    $download = $this->actingAs($user)->get(route('admin.retention.archives.download', $archive->id));

    if ($allowed) {
        $screen->assertOk()->assertSee(__('retention.title'));
        $download->assertOk();
    } else {
        $screen->assertForbidden();
        $download->assertForbidden();
    }
})->with('retention_matrix');

it('Livewire: only the admin may request a ZIP', function () {
    $placement = Placement::factory()->create();
    $tutor = User::factory()->tutor()->create();

    Livewire::actingAs($tutor)->test(Index::class)->assertForbidden();
    expect(ReportArchive::query()->count())->toBe(0);

    Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)
        ->call('requestArchiveFor', $placement->academic_year_id, $placement->cycle_id)
        ->assertHasNoErrors();
    expect(ReportArchive::query()->count())->toBe(1);
});

it('answers 404 for an unknown student or archive', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.retention.students.export', 999999), ['format' => 'json'])->assertNotFound();
    $this->actingAs($admin)->get(route('admin.retention.archives.download', 999999))->assertNotFound();
});
