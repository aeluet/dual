<?php

use App\Domain\Placements\Models\Placement;
use App\Livewire\Placements\TutorPanel;
use App\Models\User;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;

/*
| A1: helpers that return data are not callable from the browser (see the arch test
| LivewirePublicMethodsTest). Here, the user enumeration through TutorPanel.
*/

it('does not let a student read user names through the tutor panel', function () {
    $student = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($student)->create();
    $victim = User::factory()->admin()->create(['name' => 'Izen Ezkutua']);
    $this->actingAs($student);

    Livewire::test(TutorPanel::class, ['placement' => $placement])
        ->set('tutorId', (string) $victim->id)
        ->call('selectedTutorName');
})->throws(MethodNotFoundException::class);

it('never renders the name of a non-tutor id in the confirmation', function () {
    $admin = User::factory()->admin()->create();
    $placement = Placement::factory()->create();
    $victim = User::factory()->student()->create(['name' => 'Izen Ezkutua']);
    $this->actingAs($admin);

    Livewire::test(TutorPanel::class, ['placement' => $placement])
        ->set('tutorId', (string) $victim->id)
        ->assertDontSee('Izen Ezkutua');
});
