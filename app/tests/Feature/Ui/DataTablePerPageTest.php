<?php

use App\Livewire\Admin\Users\StaffTable;
use App\Models\User;
use Livewire\Livewire;

/*
| B2 · ADR-0017: the page size of the tables only takes whitelisted values (10/25/50/100),
| so a client cannot ask for the whole table in one request.
*/

it('accepts only whitelisted page sizes', function (mixed $asked, int $used) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(StaffTable::class)
        ->set('perPage', $asked)
        ->assertSet('perPage', $used)
        ->assertViewHas('rows', fn ($rows) => $rows->perPage() === $used);
})->with([
    [10, 10],
    [50, 50],
    [100, 100],
    [100000, 25],
    [0, 25],
    [-5, 25],
    [7, 25],
]);
