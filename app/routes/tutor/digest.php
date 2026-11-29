<?php

use App\Livewire\Digest\Preferences;
use Illuminate\Support\Facades\Route;

// E16 · RF-TAR-07: weekly digest opt-out. Name: tutor.digest.preferences
Route::get('/notifications', Preferences::class)->name('digest.preferences');
