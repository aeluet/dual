@props([
    'id',
    'title',
    'confirmLabel' => null,
    'cancelLabel' => null,
    'danger' => false,
    'confirmAction' => null,
])
{{--
    ConfirmDialog (UX-04, spec §10.2): native modal <dialog>; traps focus (inert page),
    closes with Esc and returns focus to the opener (resources/js/ui/dialogs.js).
    The body must say WHAT will happen and to WHOM.

    Open:    <button type="button" class="btn btn-secondary" data-dialog-open="send-access">…</button>
    Confirm: confirm-action="save"  → calls the Livewire method (wire:click) and closes,
             or put your own <form> buttons in the "actions" slot.
--}}
<dialog id="{{ $id }}" class="modal" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-body" {{ $attributes }}>
    <div class="p-6">
        <h2 id="{{ $id }}-title" class="text-xl mb-3">{{ $title }}</h2>
        <div id="{{ $id }}-body" class="mb-6">{{ $slot }}</div>
        <div class="flex flex-wrap justify-end gap-3">
            <button type="button" class="btn btn-secondary" data-dialog-close data-dialog-initial>
                {{ $cancelLabel ?? __('ui.cancel') }}
            </button>
            @isset($actions)
                {{ $actions }}
            @else
                <button type="button" @class(['btn', 'btn-danger' => $danger, 'btn-primary' => ! $danger])
                        @if ($confirmAction) wire:click="{{ $confirmAction }}" @endif data-dialog-close>
                    {{ $confirmLabel ?? __('ui.confirm') }}
                </button>
            @endisset
        </div>
    </div>
</dialog>
