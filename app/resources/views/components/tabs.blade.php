@props(['id', 'tabs' => [], 'active' => null, 'label' => ''])
{{--
    Tabs (WAI-ARIA, resources/js/ui/tabs.js): arrows/Home/End move between tabs.
    <x-tabs id="placement" :tabs="['data' => __('placements.tabs.data'), 'documents' => __('placements.tabs.documents')]" active="data" :label="__('placements.tabs.label')">
        <x-tabs.panel tabs="placement" name="data" :active="true">…</x-tabs.panel>
        <x-tabs.panel tabs="placement" name="documents">…</x-tabs.panel>
    </x-tabs>
--}}
@php $active ??= array_key_first($tabs); @endphp
<div {{ $attributes }}>
    <div role="tablist" aria-label="{{ $label }}" class="flex flex-wrap gap-1 border-b border-line mb-4">
        @foreach ($tabs as $name => $tabLabel)
            <button type="button" role="tab" data-tabs="{{ $id }}"
                    id="{{ $id }}-tab-{{ $name }}" aria-controls="{{ $id }}-panel-{{ $name }}"
                    aria-selected="{{ $name === $active ? 'true' : 'false' }}" tabindex="{{ $name === $active ? '0' : '-1' }}"
                    class="px-4 min-h-11 font-bold border-b-4 -mb-px aria-selected:border-brand-navy aria-selected:text-brand-navy border-transparent text-muted hover:text-brand-navy">
                {{ $tabLabel }}
            </button>
        @endforeach
    </div>
    {{ $slot }}
</div>
