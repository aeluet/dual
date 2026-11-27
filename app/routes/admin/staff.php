<?php

use App\Livewire\Admin\Users\Index as StaffIndex;
use Illuminate\Support\Facades\Route;

// E1 · RF-AUT-01 staff management. Name: admin.users.index
Route::get('/users', StaffIndex::class)->name('users.index');
