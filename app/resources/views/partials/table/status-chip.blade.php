{{-- DataTable cell: ->view('partials.table.status-chip', fn ($row) => ['status' => $row->status]) --}}
<x-status-chip :status="$status" />
