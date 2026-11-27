<?php

namespace App\Livewire\Dev;

use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Demo DataTable over users (local only).
 *
 * @extends DataTable<User>
 */
class SpikeTable extends DataTable
{
    public int $perPage = 2;

    public const PER_PAGE_OPTIONS = [2];

    protected function authorizeAccess(): void
    {
        abort_unless(app()->isLocal() || app()->runningUnitTests(), 404);
    }

    protected function query(): Builder
    {
        return User::query();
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
        ];
    }

    protected function caption(): string
    {
        return 'Users (demo)';
    }
}
