<?php

namespace App\Livewire\Digest;

use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * E16 · RF-TAR-07: the tutor's notification preferences — opt-out of the weekly digest.
 * The task reminders (RF-TAR-06) are not optional. Route: tutor.digest.preferences.
 */
#[Layout('components.layouts.app')]
class Preferences extends Component
{
    public bool $weeklyDigest = true;

    public function mount(): void
    {
        $user = $this->user();
        $this->authorize('updatePreferences', $user);
        $this->weeklyDigest = $user->weekly_digest;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function save(): void
    {
        $user = $this->user();
        $this->authorize('updatePreferences', $user);

        $user->forceFill(['weekly_digest' => $this->weeklyDigest])->save();
        SecurityLog::event('notification_preferences_updated', ['user_id' => $user->id, 'weekly_digest' => $this->weeklyDigest]);

        $this->dispatch('announce', message: __('digest.preferences.saved'), level: 'success');
    }

    public function render(): View
    {
        $this->authorize('updatePreferences', $this->user());

        return view('livewire.digest.preferences', [
            'day' => (string) __('digest.days.'.(int) config('dual.digest.day', 1)),
            'time' => (string) config('dual.digest.time', '07:30'),
        ])->title((string) __('digest.preferences.title'));
    }
}
