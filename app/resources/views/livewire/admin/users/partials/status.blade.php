@if ($user->active)
    <x-status-chip variant="good" icon="check-circle" :label="__('identity.staff.active')" />
@else
    <span class="inline-flex flex-wrap items-center gap-2">
        <x-status-chip variant="muted" icon="mail" :label="__('identity.staff.pending')" />
        <button type="button" class="btn btn-link text-sm" wire:click="resend({{ $user->id }})"
                wire:confirm="{{ __('identity.staff.resend_confirm', ['email' => \App\Support\Logging\MaskPersonalData::email($user->email)]) }}">
            {{ __('identity.staff.resend') }}<span class="sr-only">: {{ $user->name }}</span>
        </button>
    </span>
@endif
