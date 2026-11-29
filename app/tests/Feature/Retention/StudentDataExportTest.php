<?php

use App\Domain\Placements\Models\Placement;
use App\Livewire\Placements\Show;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Psr\Log\LoggerInterface;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\PdfText;
use Tests\Support\Retaining;

/*
| E15 · SEC-28: the admin exports every datum of a student (JSON / PDF) from the placement file,
| audited, streamed without being stored on any disk.
*/

beforeEach(function () {
    Storage::fake('documents');
    Storage::fake('public');
    Storage::fake('local');
});

function exportOf(User $admin, Placement $placement, string $format): TestResponse
{
    return test()->actingAs($admin)->post(route('admin.retention.students.export', $placement->student_id), ['format' => $format]);
}

it('exports the JSON with all the data of the student, including the DNI and the reflections', function () {
    [, $placement, $account] = Retaining::fullPlacement();
    $admin = User::factory()->admin()->create();

    $response = exportOf($admin, $placement, 'json')->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
        ->assertHeader('Cache-Control', 'no-store, private');
    expect($response->headers->get('Content-Disposition'))->toContain('datuak-'.$placement->student_id.'-')
        ->not->toContain($placement->student->last_name_1);

    $data = json_decode((string) $response->getContent(), true);
    expect($data['student']['dni'])->toBe($placement->student->dni)
        ->and($data['student']['last_name_1'])->toBe($placement->student->last_name_1)
        ->and($data['account']['email'])->toBe($account->email)
        ->and($data['placements'])->toHaveCount(1)
        ->and($data['placements'][0]['plan']['modules'])->not->toBeEmpty()
        ->and($data['placements'][0]['follow_ups'][0]['degrees'])->not->toBeEmpty()
        ->and($data['placements'][0]['evaluation']['competencies'])->toHaveCount(5)
        ->and($data['placements'][0]['reflections'][0]['answers']['done'])->toBe('Hausnarketa sekretua')
        ->and($data['placements'][0]['documents'])->toHaveCount(3)
        ->and(json_encode($data))->not->toContain('token_hash');

    // Nothing is written to any disk.
    expect(Storage::disk('public')->allFiles())->toBe([])->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('leaves the reflections out when export_includes_reflections is off', function () {
    config(['dual.retention.export_includes_reflections' => false]);
    [, $placement] = Retaining::fullPlacement();

    $data = exportOf(User::factory()->admin()->create(), $placement, 'json')->assertOk()->json();

    expect($data['placements'][0]['reflections'])->toBeNull();
});

it('exports a PDF with the same data', function () {
    [, $placement] = Retaining::fullPlacement();

    $response = exportOf(User::factory()->admin()->create(), $placement, 'pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $pdf = (string) $response->getContent();
    expect($pdf)->toStartWith('%PDF-');

    $text = PdfText::text($pdf);
    if ($text === null) {
        $this->markTestSkipped('pdftotext (poppler) is not installed.');
    }
    expect($text)->toContain('Ikaslearen datu pertsonalak')
        ->toContain($placement->student->last_name_1)
        ->toContain($placement->student->dni);
});

it('audits every export without personal data in the security log', function () {
    [, $placement] = Retaining::fullPlacement();
    $admin = User::factory()->admin()->create();
    $security = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('channel')->with('security')->andReturn($security);

    exportOf($admin, $placement, 'json')->assertOk();

    expect(Activity::query()->where('event', 'student_data_exported')->where('causer_id', $admin->id)
        ->where('subject_id', $placement->student_id)->value('properties')?->get('format'))->toBe('json');
    $security->shouldHaveReceived('info')->with('student_data_exported', Mockery::on(
        fn (array $c) => $c['student_id'] === $placement->student_id && $c['format'] === 'json' && count($c) === 4,
    ));
});

it('rejects an unknown format and a GET request', function () {
    [, $placement] = Retaining::fullPlacement();
    $admin = User::factory()->admin()->create();

    exportOf($admin, $placement, 'xml')->assertSessionHasErrors('format');
    $this->actingAs($admin)->get('/admin/retention/students/'.$placement->student_id.'/export')->assertMethodNotAllowed();
});

it('shows the export box in the placement file to the admin only', function () {
    [$tutor, $placement] = Retaining::fullPlacement();

    Livewire::actingAs(User::factory()->admin()->create())->test(Show::class, ['placement' => $placement])
        ->assertSee(__('retention.export.title'))->assertSee(route('admin.retention.students.export', $placement->student_id));
    Livewire::actingAs($tutor)->test(Show::class, ['placement' => $placement])
        ->assertDontSee(__('retention.export.title'));
});
