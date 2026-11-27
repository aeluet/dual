{{-- Session flash messages. New messages from Livewire go through the announcer (UX-09). --}}
@php
    $status = session('status');
    $statusText = null;
    if (is_string($status) && $status !== '') {
        $statusText = match (true) {
            \Illuminate\Support\Facades\Lang::has('ui.status.'.$status) => __('ui.status.'.$status),
            \Illuminate\Support\Facades\Lang::has($status) => __($status),
            default => $status,
        };
    }
@endphp
@if ($statusText)
    <div class="alert alert-success mb-6" role="status">{{ $statusText }}</div>
@endif
@if (is_string(session('error')))
    <div class="alert alert-error mb-6" role="alert">{{ session('error') }}</div>
@endif
