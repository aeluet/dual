<?php

use App\Livewire\Reflections\Form as ReflectionForm;
use App\Livewire\Reflections\StudentIndex as ReflectionsIndex;
use Illuminate\Support\Facades\Route;

// E12 · monthly reflection (RF-REF-*). role:student; ReflectionPolicy inside the components.
Route::get('/reflections', ReflectionsIndex::class)->name('reflections.index');
Route::get('/reflections/{placement}/{month}', ReflectionForm::class)
    ->whereNumber('placement')
    ->where('month', '\d{4}-(0[1-9]|1[0-2])')
    ->name('reflections.edit');
