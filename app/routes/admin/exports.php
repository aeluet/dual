<?php

use App\Http\Controllers\Exports\ExportDownloadController;
use App\Livewire\Admin\Exports\Index;
use Illuminate\Support\Facades\Route;

// E16 · bulk Excel exports (ADR-0021). Names: admin.exports.index, admin.exports.download
Route::get('/exports', Index::class)->name('exports.index');
Route::get('/exports/{export}/download', ExportDownloadController::class)
    ->middleware('throttle:30,1')
    ->name('exports.download');
