<input type="checkbox" name="selected[]" value="{{ $placement->id }}" wire:model.live="selected" class="size-6 accent-brand-navy"
       aria-label="{{ __('tutors.assign.select_one', ['name' => $placement->student->full_name]) }}">
