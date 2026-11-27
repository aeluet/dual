<?php

use App\Http\Controllers\DocumentDownloadController;
use Illuminate\Support\Facades\Route;

// E8 · RF-DOC-04 / SEC-18: download through the policy, never a public URL. Name: documents.download
Route::get('/documents/{document}/download', DocumentDownloadController::class)
    ->middleware('throttle:60,1')
    ->name('documents.download');
