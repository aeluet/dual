<?php

use App\Livewire\Catalog\ImportOutcomes;
use App\Livewire\Catalog\Index;
use App\Livewire\Catalog\Show;
use Illuminate\Support\Facades\Route;

// E2 · RF-CAT-*: cycles, aliases, modules and IE of every cycle (admin).
Route::get('/catalog', Index::class)->name('catalog.index');
Route::get('/catalog/import', ImportOutcomes::class)->name('catalog.import');
Route::get('/catalog/{cycle}', Show::class)->whereNumber('cycle')->name('catalog.show');
