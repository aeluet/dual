<?php

namespace App\Livewire\Admin\Users;

use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

/**
 * @extends DataTable<User>
 */
class StaffTable extends DataTable
{
    protected function authorizeAccess(): void
    {
        $this->authorize('viewAny', User::class);
    }

    protected function query(): Builder
    {
        return User::query()
            ->role([Role::Admin->value, Role::Tutor->value])
            ->with('roles');
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function columns(): array
    {
        return [
            Column::make('name', (string) __('identity.staff.fields.name'))->sortable()->rowHeader(),
            Column::make('email', (string) __('identity.staff.fields.email'))->sortable(),
            Column::make('roles', (string) __('identity.staff.fields.roles'))
                ->value(fn (User $u): string => $u->getRoleNames()->map(fn (string $name): string => Role::from($name)->label())->join(', ')),
            Column::make('status', (string) __('identity.staff.fields.status'))
                ->view('livewire.admin.users.partials.status', fn (User $u): array => ['user' => $u]),
        ];
    }

    protected function caption(): string
    {
        return (string) __('identity.staff.table_caption');
    }

    protected function emptyMessage(): string
    {
        return (string) __('identity.staff.empty');
    }

    #[On('staff-changed')]
    public function refreshTable(): void
    {
        // re-render
    }

    public function resend(int $userId, InviteUser $invite): void
    {
        $user = User::query()->findOrFail($userId);
        $this->authorize('invite', $user);

        /** @var User $admin */
        $admin = auth()->user();

        try {
            $invite($user, $admin);
            $this->dispatch('announce', message: __('identity.staff.resent'), level: 'success');
        } catch (TooManyInvitations) {
            $this->dispatch('announce', message: __('identity.invitation.too_many'), level: 'error');
        }
    }
}
