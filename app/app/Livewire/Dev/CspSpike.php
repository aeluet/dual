<?php

namespace App\Livewire\Dev;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * S0-3 spike (ADR-04): form (wire:model + validation), modal (ConfirmDialog) and
 * DataTable (sorting + pagination) running under the strict CSP. Local env only.
 */
#[Layout('components.layouts.app')]
class CspSpike extends Component
{
    #[Validate('required|min:3')]
    public string $name = '';

    public string $live = '';

    public int $saved = 0;

    public bool $confirmed = false;

    public function save(): void
    {
        $this->validate();
        $this->saved++;
        $this->dispatch('announce', message: __('dev.spike.saved', ['name' => $this->name]), level: 'success');
    }

    public function confirmAction(): void
    {
        $this->confirmed = true;
    }

    public function render(): View
    {
        return view('livewire.dev.csp-spike')->title('CSP spike');
    }
}
