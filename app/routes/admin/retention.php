<?php

use App\Http\Controllers\Retention\ReportArchiveDownloadController;
use App\Http\Controllers\Retention\StudentDataExportController;
use App\Livewire\Admin\Retention\Index as RetentionIndex;
use Illuminate\Support\Facades\Route;

// E15 · RF-RET-03 (what will be purged), RF-INF-03 (report ZIPs) and SEC-28 (student data export).
// Admin only (role:admin from routes/admin.php + policies). The purge itself never runs from the web.
Route::get('/retention', RetentionIndex::class)->name('retention.index');
Route::get('/retention/archives/{archive}', ReportArchiveDownloadController::class)->whereNumber('archive')->name('retention.archives.download');
Route::post('/retention/students/{student}/export', StudentDataExportController::class)
    ->whereNumber('student')->middleware('throttle:10,1')->name('retention.students.export');
