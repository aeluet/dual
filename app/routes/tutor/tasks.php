<?php

use App\Livewire\Tasks\MyTasks;
use Illuminate\Support\Facades\Route;

// E8 · "Mis tareas" (RF-TAR-05, UX-01). Name: tutor.tasks.index
Route::get('/tasks', MyTasks::class)->name('tasks.index');
