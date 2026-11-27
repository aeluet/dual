<?php

use App\Livewire\Placements\Create as PlacementCreate;
use Illuminate\Support\Facades\Route;

// E5 · RF-ALT-01…04 manual placement (DUAL Orokorra). Name: admin.placements.create
Route::get('/placements/create', PlacementCreate::class)->name('placements.create');
