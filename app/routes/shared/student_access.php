<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\NextTaskResolver;
use App\Domain\Tasks\Support\NextTask;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/*
| E7/E8 · LOCAL ONLY preview of the self-contained widgets that E5's placement file will embed
| (<livewire:student-access.button>, <livewire:documents.panel>, next task). Remove once the file exists.
| Name: dev.placement-widgets
*/
if (app()->isLocal()) {
    Route::get('/dev/placements/{placement}/widgets', function (int $placement, NextTaskResolver $next) {
        $placement = Placement::visibleTo(auth()->user())->findOrFail($placement); // B7: 404 when not visible
        Gate::authorize('view', $placement);
        $task = $next->forPlacement($placement);

        return view('dev.placement-widgets', [
            'placement' => $placement,
            'next' => $task ? NextTask::fromTask($task) : null,
        ]);
    })->name('dev.placement-widgets');
}
