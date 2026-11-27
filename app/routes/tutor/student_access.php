<?php

use App\Livewire\StudentAccess\BulkSend;
use Illuminate\Support\Facades\Route;

// E7 · RF-AUT-05/07: my students' access status and bulk send. Name: tutor.student-access.index
Route::get('/student-access', BulkSend::class)->name('student-access.index');
