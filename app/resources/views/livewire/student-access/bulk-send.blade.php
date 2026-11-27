<div>
    <h1 class="text-2xl mb-4">{{ __('invitations.bulk.title') }}</h1>
    <p class="mb-6 max-w-3xl">{{ __('invitations.bulk.intro') }}</p>

    <section class="card mb-8 max-w-3xl" aria-labelledby="bulk-title">
        <h2 id="bulk-title" class="text-lg mb-2">{{ __('invitations.bulk.action_title') }}</h2>
        <p class="mb-4">{{ trans_choice('invitations.bulk.count', $recipients, ['count' => $recipients]) }}</p>
        <button type="button" class="btn btn-primary" wire:click="prepare" @disabled($recipients === 0)>
            <x-icon name="mail" />{{ __('invitations.bulk.send') }}
        </button>
    </section>

    <x-confirm-dialog id="bulk-access" :title="__('invitations.bulk.confirm_title')" :confirm-label="__('invitations.bulk.send')" confirm-action="send">
        <p>{{ trans_choice('invitations.bulk.confirm_body', $recipients, ['count' => $recipients, 'days' => config('dual.invitation_ttl_days')]) }}</p>
    </x-confirm-dialog>

    @if ($placements->isEmpty())
        <div class="card" role="status"><p>{{ __('invitations.bulk.empty') }}</p></div>
    @else
        <table class="w-full text-left border-collapse">
            <caption class="text-left font-bold text-brand-navy mb-2">{{ __('invitations.bulk.table_caption') }}</caption>
            <thead>
                <tr class="border-b-2 border-brand-navy">
                    <th scope="col" class="py-2 px-3">{{ __('invitations.fields.student') }}</th>
                    <th scope="col" class="py-2 px-3">{{ __('invitations.fields.email') }}</th>
                    <th scope="col" class="py-2 px-3">{{ __('invitations.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($placements as $placement)
                    <tr class="border-b border-line" wire:key="access-{{ $placement->id }}">
                        <th scope="row" class="py-2 px-3 font-bold">{{ $placement->student->full_name }}</th>
                        <td class="py-2 px-3">{{ $placement->student->email ? \App\Support\Logging\MaskPersonalData::email($placement->student->email) : __('invitations.reasons.no_email') }}</td>
                        <td class="py-2 px-3">
                            <x-status-chip :status="$placement->invitation_status" />
                            @if ($placement->invitation_sent_at && $placement->invitation_status === \App\Domain\Placements\Enums\InvitationStatus::Sent)
                                <span class="text-muted">{{ format_date($placement->invitation_sent_at) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
