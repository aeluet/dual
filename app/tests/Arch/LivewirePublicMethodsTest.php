<?php

use Illuminate\Support\Str;
use Livewire\Component;

/*
| A1 / ADR-0017: every public method of a Livewire component can be called from the browser
| (wire:click, $wire.call). Public methods are therefore actions that return nothing (void)
| and call authorize(). A public method that RETURNS something must be listed here, with the
| reason; helpers used by render() or the view are protected (views can call $this->...()).
*/
const LIVEWIRE_PUBLIC_RETURNING_ALLOWED = [
    'render' => 'Livewire lifecycle, never callable from the client',
    'App\Livewire\Placements\Index::export' => 'authorize(viewAny) + scoped by visibleTo(); returns the download',
    'App\Livewire\Admin\Imports\Preview::downloadErrors' => 'authorize(view, run); returns the download',
    'App\Livewire\Placements\Create::save' => 'authorize(create); returns the redirect',
];

/** @return list<class-string<Component>> */
function livewireComponents(): array
{
    $classes = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Livewire'))) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], Str::after($file->getPathname(), app_path().'/'));
        if (class_exists($class) && is_subclass_of($class, Component::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('exposes no public Livewire method that returns data unless it is allow-listed', function () {
    $offending = [];
    foreach (livewireComponents() as $class) {
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $file = (string) $method->getFileName();
            if ($method->isStatic() || ! str_starts_with($file, app_path())) {
                continue; // framework / Livewire trait methods (pagination, uploads…)
            }
            if ((string) $method->getReturnType() === 'void' || $method->getName() === 'render') {
                continue;
            }
            $key = $method->getDeclaringClass()->getName().'::'.$method->getName();
            if (! array_key_exists($key, LIVEWIRE_PUBLIC_RETURNING_ALLOWED)) {
                $offending[] = $class.'::'.$method->getName().' (declared in '.$key.')';
            }
        }
    }

    expect(array_values(array_unique($offending)))->toBe([]);
});
