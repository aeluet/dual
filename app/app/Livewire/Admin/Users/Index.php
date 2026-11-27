<?php

namespace App\Livewire\Admin\Users;

use App\Domain\Identity\Actions\CreateStaffUser;
use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Models\User;
use App\Support\Logging\MaskPersonalData;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Staff management (RF-AUT-01): the admin creates admins/tutors and sends them an activation link.
 */
#[Layout('components.layouts.app')]
class Index extends Component
{
    public string $name = '';

    public string $email = '';

    /** @var list<string> */
    public array $roles = [];

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in([Role::Admin->value, Role::Tutor->value])],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => (string) __('identity.staff.fields.name'),
            'email' => (string) __('identity.staff.fields.email'),
            'roles' => (string) __('identity.staff.fields.roles'),
        ];
    }

    /** Step 1: validate and ask for confirmation (UX-04). */
    public function prepare(): void
    {
        $this->authorize('create', User::class);
        $this->validate();
        $this->dispatch('dialog-open', id: 'confirm-invite');
    }

    /** Step 2: create the account and send the invitation. */
    public function invite(CreateStaffUser $create, InviteUser $invite): void
    {
        $this->authorize('create', User::class);
        $this->validate();

        /** @var User $admin */
        $admin = auth()->user();
        $user = $create($this->name, $this->email, array_map(fn (string $r): Role => Role::from($r), $this->roles), $admin);

        try {
            $invite($user, $admin);
        } catch (TooManyInvitations) {
            $this->addError('email', (string) __('identity.invitation.too_many'));

            return;
        }

        $this->reset(['name', 'email', 'roles']);
        $this->dispatch('announce', message: __('identity.staff.invited'), level: 'success');
        $this->dispatch('staff-changed');
    }

    public function maskedEmail(): string
    {
        return MaskPersonalData::email($this->email);
    }

    public function render(): View
    {
        return view('livewire.admin.users.index')->title((string) __('identity.staff.title'));
    }
}
