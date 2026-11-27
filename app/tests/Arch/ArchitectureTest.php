<?php

/*
| Cross-cutting rules (plan §4.2, §11). Keep them green: they protect parallel work.
*/

arch('no debug helpers are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('env() is only called inside config/')
    ->expect('env')
    ->not->toBeUsedIn('App')
    ->ignoring('App\Console\Commands\CheckLangParity');

arch('domain models extend Eloquent')
    ->expect('App\Domain\*\Models')
    ->toExtend('Illuminate\Database\Eloquent\Model');

arch('actions are final invokable classes')
    ->expect('App\Domain\*\Actions')
    ->toBeFinal();

arch('policies have the Policy suffix')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy');

arch('the domain does not depend on HTTP or Livewire')
    ->expect('App\Domain')
    ->not->toUse(['App\Http', 'App\Livewire', 'Livewire']);

it('never uses $guarded = [] (SEC-11)', function () {
    $offenders = [];
    foreach (phpFiles(app_path()) as $file) {
        if (preg_match('/\$guarded\s*=\s*\[\s*\]/', (string) file_get_contents($file))) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('declares an explicit $fillable on every model (SEC-11)', function () {
    $offenders = [];
    foreach (phpFiles(app_path('Domain')) as $file) {
        $code = (string) file_get_contents($file);
        if (str_contains($file, '/Models/') && preg_match('/class \w+ extends (Model|Pivot)/', $code) && ! str_contains($code, 'protected $fillable')) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('never prints raw HTML with {!! !!} in our views (SEC-14)', function () {
    $offenders = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php') && str_contains((string) file_get_contents($file->getPathname()), '{!!')) {
            $offenders[] = $file->getPathname();
        }
    }

    expect($offenders)->toBe([]);
});

it('never queries placements without visibleTo() in Livewire or HTTP (RF-ROL-01)', function () {
    $offenders = [];
    foreach ([app_path('Livewire'), app_path('Http')] as $dir) {
        foreach (phpFiles($dir) as $file) {
            $code = (string) file_get_contents($file);
            if (preg_match('/Placement::(query|all|where|find|findOrFail|first|get|paginate|with|whereKey|orderBy|latest)\s*\(/', $code)) {
                $offenders[] = $file;
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('never interpolates input into raw SQL helpers (SEC-13)', function () {
    $offenders = [];
    foreach (phpFiles(app_path()) as $file) {
        if (preg_match('/(whereRaw|orderByRaw|selectRaw|havingRaw)\(\s*"[^"]*\$/', (string) file_get_contents($file))) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

/**
 * @return list<string>
 */
function phpFiles(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }

    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }

    return $files;
}
