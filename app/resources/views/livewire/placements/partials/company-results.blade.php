{{-- Results of the company look-up (RF-ALT-04). Each result is a button: keyboard operable. --}}
@if ($results->isNotEmpty())
    <ul class="mb-4 flex flex-col gap-1" aria-label="{{ __('students.create.company.results') }}">
        @foreach ($results as $result)
            <li wire:key="company-{{ $result->id }}">
                <button type="button" class="btn btn-secondary w-full justify-start text-left" wire:click="selectCompany({{ $result->id }})">
                    <span><span class="font-bold">{{ $result->name }}</span> · {{ $result->cif }}@if ($result->territory) · {{ $result->territory }}@endif</span>
                    <span class="sr-only">{{ __('students.create.company.choose') }}</span>
                </button>
            </li>
        @endforeach
    </ul>
@elseif (mb_strlen(trim($this->companySearch)) >= 2)
    <p class="field-hint mb-4" role="status">{{ __('students.create.company.no_results') }}</p>
@endif
