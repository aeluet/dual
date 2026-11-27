<section class="card" aria-labelledby="access-title-{{ $placementId }}">
    <h2 id="access-title-{{ $placementId }}" class="text-lg mb-3">{{ __('invitations.button.title') }}</h2>

    <p class="mb-3">
        <span class="sr-only">{{ __('invitations.button.status') }}:</span>
        <x-status-chip :status="$state" />
    </p>

    @if ($canSend && ! $state->isActive())
        @php $reasonsId = 'access-reasons-'.$placementId; @endphp

        @if ($reasons !== [])
            <div id="{{ $reasonsId }}" class="mb-3">
                <p class="font-bold">{{ __('invitations.button.why_disabled') }}</p>
                <ul class="list-disc ps-6">
                    @foreach ($reasons as $reason)
                        <li>{{ __($reason) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <button type="button" class="btn btn-primary" wire:click="prepare"
                @if ($reasons !== []) disabled aria-describedby="{{ $reasonsId }}" @endif>
            <x-icon name="mail" />
            {{ $state->wasSent() ? __('invitations.button.resend') : __('invitations.button.send') }}
        </button>

        <x-confirm-dialog :id="$this->dialogId()"
                          :title="$state->wasSent() ? __('invitations.confirm.title_resend') : __('invitations.confirm.title')"
                          :confirm-label="$state->wasSent() ? __('invitations.button.resend') : __('invitations.button.send')"
                          confirm-action="send">
            <p class="mb-2">{{ __('invitations.confirm.body', ['email' => $maskedEmail, 'name' => $studentName, 'days' => $ttlDays]) }}</p>
            @if ($state->wasSent())
                <p>{{ __('invitations.confirm.resend_note') }}</p>
            @endif
        </x-confirm-dialog>
    @endif
</section>
