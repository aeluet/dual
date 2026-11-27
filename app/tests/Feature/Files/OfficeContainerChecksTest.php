<?php

use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Domain\Documents\Support\DocumentFileInspector;
use App\Domain\Imports\Exceptions\ImportFileRejected;
use App\Domain\Imports\Parsers\SpreadsheetReader;
use App\Livewire\Admin\Imports\Upload;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Support\SpreadsheetFactory;

/*
| B3 / B9 · ADR-0017: OOXML containers are opened with ZipArchive BEFORE PhpSpreadsheet:
| imports whose total uncompressed size goes over config('dual.imports.max_uncompressed_mb')
| are refused (zip bomb), and uploaded DOCX/XLSX documents with macros or external links too.
*/

/** Copy of $source with extra zip entries. */
function withEntries(string $source, array $entries, string $extension): string
{
    $path = sys_get_temp_dir().'/'.uniqid('ooxml', true).'.'.$extension;
    copy($source, $path);
    $zip = new ZipArchive;
    $zip->open($path);
    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return $path;
}

function minimalDocx(array $extra = []): string
{
    $path = sys_get_temp_dir().'/'.uniqid('docx', true).'.docx';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>');
    foreach ($extra as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return $path;
}

it('refuses imports that expand over the uncompressed limit before PhpSpreadsheet reads them', function () {
    config(['dual.imports.max_uncompressed_mb' => 1]);
    $bomb = withEntries(SpreadsheetFactory::xlsx([['a', 'b']]), ['xl/media/pad.bin' => str_repeat("\0", 2 * 1024 * 1024)], 'xlsx');
    expect(filesize($bomb))->toBeLessThan(100 * 1024);

    try {
        iterator_to_array(app(SpreadsheetReader::class)->rows($bomb, ['Xlsx'], 10));
        $this->fail('not rejected');
    } catch (ImportFileRejected $e) {
        expect($e->reason)->toBe('too_large_uncompressed')
            ->and(__($e->translationKey(), ['mb' => 1]))->not->toBe($e->translationKey());
    }

    expect(fn () => app(SpreadsheetReader::class)->declaredRows($bomb, ['Xlsx']))->toThrow(ImportFileRejected::class);
});

it('still reads a normal xlsx under the limit', function () {
    $rows = app(SpreadsheetReader::class)->read(SpreadsheetFactory::xlsx([['a', 'b']]), ['Xlsx'], 10);

    expect($rows[1])->toBe(['A' => 'a', 'B' => 'b']);
});

it('refuses the zip bomb already at upload, with a translated message', function () {
    config(['dual.imports.max_uncompressed_mb' => 1]);
    $bomb = withEntries(SpreadsheetFactory::xlsx([['a']], 'Hoja 1', 'xlsm'), ['xl/media/pad.bin' => str_repeat("\0", 2 * 1024 * 1024)], 'xlsm');
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(Upload::class, ['kind' => 'placements'])
        ->set('file', UploadedFile::fake()->createWithContent('datosAlumnos-x.xlsm', (string) file_get_contents($bomb)))
        ->call('save')
        ->assertHasErrors('file')
        ->assertSee(__('imports.upload.too_large_uncompressed', ['mb' => 1]));
});

it('refuses uploaded office documents with macros or external links (B9)', function (string $entry) {
    $path = minimalDocx([$entry => 'x']);

    expect(fn () => app(DocumentFileInspector::class)->inspect(new UploadedFile($path, 'kontratua.docx', null, null, true)))
        ->toThrow(InvalidDocumentFile::class);
})->with(['word/vbaProject.bin', 'xl/externalLinks/externalLink1.xml', 'word/externalLinks/x.xml']);

it('accepts a clean docx', function () {
    $result = app(DocumentFileInspector::class)->inspect(new UploadedFile(minimalDocx(), 'kontratua.docx', null, null, true));

    expect($result['extension'])->toBe('docx');
});
