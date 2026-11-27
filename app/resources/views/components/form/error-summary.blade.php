{{-- Error summary at the top of a form (spec §10.2). Receives focus via autofocus on full page loads. --}}
@if ($errors->any())
    <div class="alert alert-error mb-6" role="alert" tabindex="-1">
        <h2 class="text-base text-bad mb-1">{{ trans_choice('ui.errors_summary', $errors->count(), ['count' => $errors->count()]) }}</h2>
        <ul class="list-disc ps-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
