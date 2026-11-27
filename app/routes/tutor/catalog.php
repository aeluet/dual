<?php

use App\Livewire\Admin\Imports\Preview;
use App\Livewire\Catalog\ImportOutcomes;
use App\Livewire\Catalog\Index;
use App\Livewire\Catalog\Show;
use Illuminate\Support\Facades\Route;

// E2 · RF-CAT-03/04: a tutor sees and edits only the catalogue of their cycles (policies decide).
Route::get('/catalog', Index::class)->name('catalog.index');
Route::get('/catalog/import', ImportOutcomes::class)->name('catalog.import');
Route::get('/catalog/{cycle}', Show::class)->whereNumber('cycle')->name('catalog.show');
Route::get('/catalog/imports/{run}', Preview::class)->whereNumber('run')->name('catalog.imports.show');
