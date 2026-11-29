<?php

use App\Livewire\Planning\Editor;
use Illuminate\Support\Facades\Route;

// E11 · Individual plan editor (RF-PLA-01/02/06). Name: tutor.plan.edit. Own tutor only
// (IndividualPlanPolicy inside the component); the read-only plan lives in the placement file.
Route::get('/placements/{placement}/plan', Editor::class)->whereNumber('placement')->name('plan.edit');
