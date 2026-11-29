<?php

use App\Http\Controllers\Planning\PlanMatrixPdfController;
use Illuminate\Support\Facades\Route;

// RF-PLA-08 · the planning matrix as PDF. Name: plan.matrix.pdf. Own tutor and own student
// (IndividualPlanPolicy::view inside the controller); never the admin (C-10).
Route::get('/placements/{placement}/plan/matrix.pdf', PlanMatrixPdfController::class)
    ->whereNumber('placement')
    ->middleware('throttle:30,1')
    ->name('plan.matrix.pdf');
