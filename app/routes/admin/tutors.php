<?php

use App\Livewire\Admin\Tutors\Assign as TutorsAssign;
use App\Livewire\Admin\Tutors\Cycles as TutorCycles;
use App\Livewire\Admin\Tutors\Index as TutorsIndex;
use Illuminate\Support\Facades\Route;

// E6 · RF-TUT-01…06: tutors, their workload and cycles; bulk assignment.
Route::get('/tutors', TutorsIndex::class)->name('tutors.index');
Route::get('/tutors/assign', TutorsAssign::class)->name('tutors.assign');
Route::get('/tutors/{tutor}/cycles', TutorCycles::class)->whereNumber('tutor')->name('tutors.cycles');
