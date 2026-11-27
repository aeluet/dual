<?php

use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

/*
| Spec §3 "Documentos: ver" (+ RF-DOC-04): role × own/other → download allowed?
*/

function downloadActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

function documentFor(User $actor, string $role, bool $own): Document
{
    $placement = match (true) {
        ! $own => Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create(),
        $role === 'tutor' => Placement::factory()->tutoredBy($actor)->create(),
        $role === 'student' => Placement::factory()->forStudentUser($actor)->create(),
        default => Placement::factory()->create(),
    };

    $document = Document::factory()->create(['placement_id' => $placement->id, 'original_name' => 'kontratua.pdf']);
    Storage::disk('documents')->put($document->path, '%PDF-1.4 test');

    return $document;
}

beforeEach(fn () => Storage::fake('documents'));

it('applies the §3 matrix to document downloads', function (string $role, bool $own, bool $allowed) {
    $user = downloadActor($role);
    $document = documentFor($user, $role, $own);

    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logged) {
        $logged[] = $e->message;
    });

    $response = $this->actingAs($user)->get(route('documents.download', $document));

    if ($allowed) {
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('kontratua.pdf');
        expect($response->streamedContent())->toBe('%PDF-1.4 test')
            ->and($logged)->toContain('document_downloaded');
    } else {
        $response->assertNotFound(); // B7: a document of a placement you cannot see does not exist
        expect($logged)->not->toContain('document_downloaded');
    }
})->with([
    ['admin', false, true],
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, true],
    ['student', false, false],
]);

it('applies the §3 matrix to upload/delete abilities', function (string $role, bool $own, bool $allowed) {
    $user = downloadActor($role);
    $document = documentFor($user, $role, $own);

    expect($user->can('create', [Document::class, $document->placement()->firstOrFail()]))->toBe($allowed)
        ->and($user->can('delete', $document))->toBe($allowed);
})->with([
    ['admin', false, true],
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, false],
    ['student', false, false],
]);

it('requires authentication to download', function () {
    $document = Document::factory()->create();

    $this->get(route('documents.download', $document))->assertRedirect('/login');
});

it('answers 404 for a document that does not exist and for one of an invisible placement alike (B7)', function () {
    $tutor = downloadActor('tutor');
    $foreign = documentFor($tutor, 'tutor', false);

    $this->actingAs($tutor);
    $this->get(route('documents.download', $foreign))->assertNotFound();
    $this->get(route('documents.download', 999999))->assertNotFound();
});
