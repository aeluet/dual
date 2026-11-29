<?php

use App\Http\Controllers\Evaluation\EvaluationPdfController;
use Illuminate\Support\Facades\Route;

// E13 · RF-EVA-07: official bilingual ficha (PDF) of the final evaluation. Name: tutor.evaluation.pdf.
// Own tutor only (EvaluationPolicy::downloadPdf). The form itself is the "Evaluación" tab of the placement file.
Route::get('/placements/{placement}/evaluation.pdf', EvaluationPdfController::class)
    ->whereNumber('placement')
    ->middleware('throttle:30,1')
    ->name('evaluation.pdf');
