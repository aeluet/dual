<?php

use App\Livewire\Admin\Imports\Index;
use App\Livewire\Admin\Imports\Preview;
use App\Livewire\Admin\Imports\Upload;
use Illuminate\Support\Facades\Route;

// E3/E4 · RF-IMP-*, RF-CAL-*: history, upload (placements | calendar) and preview of every import run.
Route::get('/imports', Index::class)->name('imports.index');
Route::get('/imports/new/{kind}', Upload::class)->whereIn('kind', ['placements', 'calendar'])->name('imports.create');
Route::get('/imports/{run}', Preview::class)->whereNumber('run')->name('imports.show');
