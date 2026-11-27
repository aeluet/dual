<?php

use App\Livewire\Placements\Index as PlacementsIndex;
use App\Livewire\Placements\Show as PlacementShow;
use Illuminate\Support\Facades\Route;

// E5 · "Mis alumnos" (RF-LST-*) and the placement file (RF-EXP-*). Admin + tutor (+ student for
// their own file). Authorisation: PlacementPolicy inside the components (RF-ROL-02).
Route::get('/placements', PlacementsIndex::class)->name('placements.index');
Route::get('/placements/{placement}', PlacementShow::class)->whereNumber('placement')->name('placements.show');
