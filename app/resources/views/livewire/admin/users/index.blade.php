<div>
    <h1 class="text-2xl mb-6">{{ __('identity.staff.title') }}</h1>

    <section class="card mb-8 max-w-2xl" aria-labelledby="invite-title">
        <h2 id="invite-title" class="text-lg mb-4">{{ __('identity.staff.invite_title') }}</h2>
        <x-form.error-summary />
        <form wire:submit="prepare" novalidate>
            <x-form.input name="name" :label="__('identity.staff.fields.name')" wire:model="name" autocomplete="off" required />
            <x-form.input name="email" type="email" :label="__('identity.staff.fields.email')" wire:model="email" autocomplete="off" required />
            <fieldset class="mb-4" @error('roles') aria-describedby="roles-error" @enderror>
                <legend class="field-label">{{ __('identity.staff.fields.roles') }}</legend>
                @foreach ([\App\Domain\Identity\Enums\Role::Admin, \App\Domain\Identity\Enums\Role::Tutor] as $role)
                    <div class="flex items-center gap-2 min-h-11">
                        <input type="checkbox" id="role-{{ $role->value }}" value="{{ $role->value }}" wire:model="roles" class="size-5 accent-brand-navy">
                        <label for="role-{{ $role->value }}">{{ $role->label() }}</label>
                    </div>
                @endforeach
                @error('roles')<p id="roles-error" class="field-error">{{ $message }}</p>@enderror
            </fieldset>
            <button type="submit" class="btn btn-primary"><x-icon name="mail" />{{ __('identity.staff.invite') }}</button>
        </form>
    </section>

    <x-confirm-dialog id="confirm-invite" :title="__('identity.staff.confirm_title')" :confirm-label="__('identity.staff.invite')" confirm-action="invite">
        <p>{{ __('identity.staff.confirm_body', ['email' => $this->maskedEmail()]) }}</p>
    </x-confirm-dialog>

    <livewire:admin.users.staff-table />
</div>
