{{-- RF-EXP-02: "dato importado" mark (icon + text, never colour alone). Expects $placement and $field. --}}
@if ($placement->isFieldImported($field))
    <span class="chip chip-navy ms-1 align-middle" title="{{ __('placement_file.imported_hint') }}">
        <x-icon name="upload" class="size-4" /><span>{{ __('placement_file.imported') }}</span>
    </span>
@endif
