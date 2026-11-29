<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Enums\PurgeRunMode;
use App\Domain\Retention\Enums\PurgeRunStatus;
use App\Domain\Retention\Models\PurgeRun;
use App\Livewire\Admin\Retention\Index;
use App\Models\User;
use Livewire\Livewire;

/*
| E15 · admin retention screen: purge status (pending DPO), the list of what will be purged within
| notice_days (RF-RET-03) with one ZIP button per cycle/year, last runs, and the menu entry.
*/

it('shows the purge as disabled pending the DPO and the upcoming placements', function () {
    config(['dual.features.purge' => false]);
    $soon = Placement::factory()->create();
    Placement::query()->whereKey($soon->id)->update(['purge_after' => now()->addDays(10)->toDateString()]);
    $later = Placement::factory()->create();
    PurgeRun::query()->create(['mode' => PurgeRunMode::DryRun, 'status' => PurgeRunStatus::Finished, 'run_on' => today(), 'candidates' => 3, 'started_at' => now()]);

    Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)
        ->assertSee(__('retention.status.disabled'))
        ->assertSee($soon->student->full_name)
        ->assertDontSee($later->student->full_name)
        ->assertSee(__('retention.upcoming.not_notified'))
        ->assertSee(__('retention.run_modes.dry_run'))
        ->assertSee(__('retention.upcoming.prepare_zip', ['cycle' => $soon->cycle->code, 'year' => $soon->academicYear->code, 'count' => 1]));
});

it('shows the empty states', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)
        ->assertSee(__('retention.upcoming.empty'))
        ->assertSee(__('retention.runs.empty'))
        ->assertSee(__('retention.archives.list_empty'));
});

it('adds the menu entry for the admin only', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee(route('admin.retention.index'));
    $this->actingAs(User::factory()->tutor()->create())->get('/')->assertDontSee(route('admin.retention.index'));
});
