<?php

use App\Livewire\Tasks\AdminOverview;
use Illuminate\Support\Facades\Route;

// E8 · RF-TAR-08 / A-5: incomplete placements and tasks overdue > 7 days. Name: admin.tasks.index
Route::get('/tasks', AdminOverview::class)->name('tasks.index');
