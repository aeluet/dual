<?php

use App\Domain\Documents\Actions\StoreDocument;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Documents\Panel;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => Storage::fake('documents'));

function pdfUpload(string $name = 'kontratua.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n");
}

function docxUpload(string $name = 'konpromisoa.docx', bool $withWordPart = true): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships/>');
    if ($withWordPart) {
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document/>');
    }
    $zip->close();

    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

it('stores a PDF on the private disk with a UUID name (SEC-17/18)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->set('type', 'contract')
        ->set('upload', pdfUpload('../../etc/Kontratua sinatuta.pdf'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $document = Document::query()->sole();
    expect($document->path)->toMatch('/^'.$placement->id.'\/[0-9a-f-]{36}\.pdf$/')
        ->and($document->original_name)->toBe('Kontratua sinatuta.pdf')
        ->and($document->mime)->toBe('application/pdf')
        ->and($document->version)->toBe(1)
        ->and($document->uploaded_by)->toBe($tutor->id);
    Storage::disk('documents')->assertExists($document->path);
    expect(is_dir(public_path('documents')))->toBeFalse();
});

it('keeps the previous version when the same type is uploaded again (RF-DOC-06)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $store = app(StoreDocument::class);

    $v1 = $store($placement, DocumentType::Contract, pdfUpload(), $tutor);
    $v2 = $store($placement, DocumentType::Contract, pdfUpload(), $tutor);
    $other = $store($placement, DocumentType::Calendar, pdfUpload(), $tutor);

    expect([$v1->version, $v2->version, $other->version])->toBe([1, 2, 1]);
    Storage::disk('documents')->assertExists([$v1->path, $v2->path]);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->assertSee(__('documents.panel.previous'));
});

it('rejects files whose content does not match the extension (RF-DOC-03)', function (UploadedFile $file) {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->set('upload', $file)
        ->call('save')
        ->assertHasErrors('upload');

    expect(Document::query()->count())->toBe(0)
        ->and(Storage::disk('documents')->allFiles())->toBe([]);
})->with([
    'php renamed to pdf' => fn () => UploadedFile::fake()->createWithContent('kontratua.pdf', "<?php echo shell_exec(\$_GET['c']); ?>\n"),
    'html renamed to pdf' => fn () => UploadedFile::fake()->createWithContent('kontratua.pdf', '<html><script>alert(1)</script></html>'),
    'png renamed to pdf' => fn () => UploadedFile::fake()->image('irudia.pdf'),
    'zip renamed to docx' => fn () => docxUpload('konpromisoa.docx', withWordPart: false),
    'php file' => fn () => UploadedFile::fake()->createWithContent('shell.php', '<?php phpinfo();'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('irudia.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
    'empty pdf' => fn () => UploadedFile::fake()->createWithContent('hutsa.pdf', ''),
]);

it('rejects a .php renamed to .pdf in the domain action too', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();

    app(StoreDocument::class)($placement, DocumentType::Contract, UploadedFile::fake()->createWithContent('a.pdf', '<?php echo 1;'), $tutor);
})->throws(InvalidDocumentFile::class);

it('rejects files over 10 MB', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->set('upload', UploadedFile::fake()->create('handia.pdf', 10241, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('upload');
});

it('accepts DOCX, XLSX-like Office, JPG and PNG files', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $store = app(StoreDocument::class);

    expect($store($placement, DocumentType::StudentCommitment, docxUpload(), $tutor)->path)->toEndWith('.docx')
        ->and($store($placement, DocumentType::Other, UploadedFile::fake()->image('argazkia.jpg'), $tutor)->mime)->toBe('image/jpeg')
        ->and($store($placement, DocumentType::Other, UploadedFile::fake()->image('argazkia.png'), $tutor)->mime)->toBe('image/png');
});

it('shows the mandatory checklist and closes the documents task when complete (RF-DOC-05)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $store = app(StoreDocument::class);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->assertSee(__('documents.types.student_commitment'))
        ->assertSee(__('documents.panel.missing'));

    $store($placement, DocumentType::Contract, pdfUpload(), $tutor);
    $store($placement, DocumentType::StudentCommitment, pdfUpload(), $tutor);
    $task = fn () => Task::query()->where('placement_id', $placement->id)->where('type', 'documents')->firstOrFail();
    expect($task()->status)->toBe(TaskStatus::Pending);

    $store($placement, DocumentType::Calendar, pdfUpload(), $tutor);
    expect($task()->status)->toBe(TaskStatus::Done)
        ->and($task()->source_type)->not->toBeNull();
});

it('lets the tutor delete a document after confirming', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $document = app(StoreDocument::class)($placement, DocumentType::Contract, pdfUpload(), $tutor);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('askDelete', $document->id)
        ->assertDispatched('dialog-open', id: 'delete-document-'.$placement->id)
        ->assertSee('kontratua.pdf')
        ->call('delete')
        ->assertDispatched('announce');

    expect(Document::query()->count())->toBe(0);
    Storage::disk('documents')->assertMissing($document->path);
});

it('gives the student a read-only panel (RF-DOC-02)', function () {
    $student = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($student)->create();
    $document = Document::factory()->create(['placement_id' => $placement->id]);

    Livewire::actingAs($student)->test(Panel::class, ['placement' => $placement])
        ->assertSee(__('documents.panel.download'))
        ->assertDontSee(__('documents.panel.upload_title'))
        ->call('save') // B6: the temporary upload itself is refused, see below
        ->assertForbidden();

    Livewire::actingAs($student)->test(Panel::class, ['placement' => $placement])
        ->call('askDelete', $document->id)
        ->assertForbidden();
});

it('refuses the panel of a placement that is not yours', function (string $role) {
    $placement = Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();
    $actor = $role === 'tutor' ? User::factory()->tutor()->create() : User::factory()->student()->create();

    Livewire::actingAs($actor)->test(Panel::class, ['placement' => $placement])->assertForbidden();
})->with(['tutor', 'student']);

it('never deletes another placement\'s document through a crafted id', function () {
    $tutor = User::factory()->tutor()->create();
    $mine = Placement::factory()->tutoredBy($tutor)->create();
    $foreign = Document::factory()->create();

    expect(fn () => Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $mine])->call('askDelete', $foreign->id))
        ->toThrow(ModelNotFoundException::class)
        ->and($foreign->fresh())->not->toBeNull();
});

it('does not let the student start a temporary upload (B6)', function () {
    $student = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($student)->create();

    Livewire::actingAs($student)->test(Panel::class, ['placement' => $placement])
        ->call('_startUpload', 'upload', [['name' => 'x.pdf', 'size' => 10, 'type' => 'application/pdf']], false)
        ->assertForbidden();
});

it('still lets the own tutor start a temporary upload (B6)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('_startUpload', 'upload', [['name' => 'x.pdf', 'size' => 10, 'type' => 'application/pdf']], false)
        ->assertOk()
        ->assertDispatched('upload:generatedSignedUrl');
});
