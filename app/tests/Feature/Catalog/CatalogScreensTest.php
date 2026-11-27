<?php

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Catalog\Notifications\CatalogChangedNotification;
use App\Domain\Imports\Models\ImportRun;
use App\Livewire\Catalog\ImportOutcomes;
use App\Livewire\Catalog\Index;
use App\Livewire\Catalog\Show;
use App\Models\User;
use Database\Seeders\CycleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('imports');
    $this->seed(CycleSeeder::class);
    $this->wag = Cycle::query()->where('code', 'WAG')->firstOrFail();
    $this->admin = User::factory()->admin()->create();
});

function tutorOf(Cycle $cycle): User
{
    $tutor = User::factory()->tutor()->create();
    $tutor->cycles()->attach($cycle->id, ['origin' => TutorCycleOrigin::Manual]);

    return $tutor;
}

it('lets the admin create and edit cycles', function () {
    Livewire::actingAs($this->admin)->test(Index::class)
        ->call('create')
        ->set('code', 'smr')
        ->set('nameEu', '  Mikroinformatika  sistemak ')
        ->set('level', 'CFGM')
        ->call('save')
        ->assertHasNoErrors();

    $smr = Cycle::query()->where('code', 'SMR')->firstOrFail();
    expect($smr->name_eu)->toBe('Mikroinformatika sistemak');

    Livewire::actingAs($this->admin)->test(Index::class)
        ->call('edit', $smr->id)
        ->set('code', 'WAG')
        ->call('save')
        ->assertHasErrors('code')
        ->set('code', 'SMR')
        ->set('active', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($smr->refresh()->active)->toBeFalse();
});

it('shows a tutor only their cycles and forbids cycle edition', function () {
    $tutor = tutorOf($this->wag);
    Cycle::factory()->create(['code' => 'OTHER1', 'name_eu' => 'Beste zikloa']);

    Livewire::actingAs($tutor)->test(Index::class)
        ->assertSee('WAG')->assertDontSee('OTHER1')
        ->call('create')->assertForbidden();
});

it('manages aliases (admin only)', function () {
    Livewire::actingAs($this->admin)->test(Show::class, ['cycle' => $this->wag])
        ->set('aliasText', 'Web Aplikazioen  Garapena (LOE)')
        ->set('aliasSource', 'xls_eu')
        ->call('addAlias')
        ->assertHasNoErrors();

    $alias = CycleAlias::query()->where('alias', 'web aplikazioen garapena loe')->firstOrFail();

    $other = Cycle::factory()->create();
    Livewire::actingAs($this->admin)->test(Show::class, ['cycle' => $other])
        ->set('aliasText', 'web aplikazioen garapena loe')
        ->call('addAlias')
        ->assertHasErrors('aliasText');

    Livewire::actingAs(tutorOf($this->wag))->test(Show::class, ['cycle' => $this->wag])
        ->call('removeAlias', $alias->id)->assertForbidden();

    Livewire::actingAs($this->admin)->test(Show::class, ['cycle' => $this->wag])->call('removeAlias', $alias->id);
    expect(CycleAlias::query()->whereKey($alias->id)->exists())->toBeFalse();
});

it('lets a tutor edit the IE of their cycle and notifies the others (C-12), with lang="eu"', function () {
    Notification::fake();
    $tutor = tutorOf($this->wag);
    $colleague = tutorOf($this->wag);

    Livewire::actingAs($tutor)->test(Show::class, ['cycle' => $this->wag])
        ->call('newModule')
        ->set('text', 'DATU BASEAK')
        ->call('save')
        ->assertHasNoErrors();

    $module = Module::query()->where('cycle_id', $this->wag->id)->firstOrFail();

    Livewire::actingAs($tutor)->test(Show::class, ['cycle' => $this->wag])
        ->call('newOutcome', $module->id)
        ->set('text', 'Datu-baseen elementuak ezagutzen ditu.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSeeHtml('lang="eu">Datu-baseen elementuak ezagutzen ditu.')
        ->call('toggleOutcome', LearningOutcome::query()->firstOrFail()->id);

    expect(LearningOutcome::query()->firstOrFail()->active)->toBeFalse()
        ->and(LearningOutcome::query()->count())->toBe(1);

    Notification::assertSentTo([$colleague, $this->admin], CatalogChangedNotification::class);
    Notification::assertNotSentTo($tutor, CatalogChangedNotification::class);
});

it('validates duplicated numbers', function () {
    Module::factory()->create(['cycle_id' => $this->wag->id, 'number' => 1]);

    Livewire::actingAs($this->admin)->test(Show::class, ['cycle' => $this->wag])
        ->call('newModule')
        ->set('number', '1')
        ->set('text', 'X')
        ->call('save')
        ->assertHasErrors('number');
});

it('forbids a tutor without the cycle (403)', function () {
    $tutor = User::factory()->tutor()->create();

    $this->actingAs($tutor)->get(route('tutor.catalog.show', ['cycle' => $this->wag]))->assertForbidden();
    Livewire::actingAs($tutor)->test(Show::class, ['cycle' => $this->wag])->assertForbidden();
});

it('deduces the cycle from IE_Ziklo_<CODE>.xlsx and opens the preview', function () {
    $tutor = tutorOf($this->wag);
    $file = UploadedFile::fake()->createWithContent('IE_Ziklo_WAG.xlsx', (string) file_get_contents(base_path('tests/Fixtures/IE_Ziklo_WAG.xlsx')));

    Livewire::actingAs($tutor)->test(ImportOutcomes::class)
        ->set('file', $file)
        ->assertSet('cycleId', (string) $this->wag->id)
        ->assertSet('deduced', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('tutor.catalog.imports.show', ['run' => ImportRun::query()->latest('id')->value('id')]));

    $run = ImportRun::query()->latest('id')->firstOrFail();
    expect($run->cycle_id)->toBe($this->wag->id)->and($run->user_id)->toBe($tutor->id);

    $this->actingAs($tutor)->get(route('tutor.catalog.imports.show', ['run' => $run]))->assertOk()->assertSee('MARKATZEKO LENGOAIAK');
});

it('does not let a tutor import into a cycle that is not theirs', function () {
    $tutor = tutorOf($this->wag);
    $other = Cycle::factory()->create();
    $file = UploadedFile::fake()->createWithContent('IE_Ziklo_X.xlsx', (string) file_get_contents(base_path('tests/Fixtures/IE_Ziklo_WAG.xlsx')));

    Livewire::actingAs($tutor)->test(ImportOutcomes::class)
        ->set('file', $file)
        ->set('cycleId', (string) $other->id)
        ->call('save')
        ->assertHasErrors('cycleId');

    expect(ImportRun::query()->count())->toBe(0);
});

it('renders the catalogue pages over HTTP', function () {
    $tutor = tutorOf($this->wag);

    $this->actingAs($this->admin)->get(route('admin.catalog.index'))->assertOk()->assertSee('WAG');
    $this->actingAs($this->admin)->get(route('admin.catalog.show', ['cycle' => $this->wag]))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.catalog.import'))->assertOk();
    $this->actingAs($tutor)->get(route('tutor.catalog.index'))->assertOk()->assertSee('WAG');
    $this->actingAs($tutor)->get(route('tutor.catalog.import'))->assertOk();
});
