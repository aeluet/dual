<?php

use App\Http\Controllers\Dev\EvaluationPdfSampleController;
use App\Livewire\Dev\CspSpike;
use Illuminate\Support\Facades\Route;

// Local only (see routes/web.php). S0-3 / S0-7.
Route::view('/styleguide', 'dev.styleguide')->name('styleguide');
Route::get('/csp-spike', CspSpike::class)->middleware('auth')->name('csp-spike');
Route::get('/pdf/evaluation-sample', EvaluationPdfSampleController::class)->name('pdf.evaluation-sample'); // S0-4 (ADR-0007)
