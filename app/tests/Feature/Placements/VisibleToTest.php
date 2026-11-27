<?php

use App\Domain\Placements\Models\Placement;
use App\Models\User;

// RF-ROL-01: the single scope for placements.
beforeEach(function () {
    $this->tutorA = User::factory()->tutor()->create();
    $this->tutorB = User::factory()->tutor()->create();
    $this->studentUser = User::factory()->student()->create();

    $this->own = Placement::factory()->tutoredBy($this->tutorA)->forStudentUser($this->studentUser)->create();
    $this->other = Placement::factory()->tutoredBy($this->tutorB)->create();
    $this->unassigned = Placement::factory()->create();
});

it('shows everything to admins', function () {
    $admin = User::factory()->admin()->create();
    expect(Placement::visibleTo($admin)->count())->toBe(3);
});

it('shows tutors only the placements they currently tutor (ADR-08)', function () {
    expect(Placement::visibleTo($this->tutorA)->pluck('id')->all())->toBe([$this->own->id]);
});

it('shows students only their own placement', function () {
    expect(Placement::visibleTo($this->studentUser)->pluck('id')->all())->toBe([$this->own->id]);
});

it('shows nothing to users without roles', function () {
    expect(Placement::visibleTo(User::factory()->create())->count())->toBe(0);
});

it('combines roles: a tutor who is also admin sees everything', function () {
    $this->tutorA->assignRole('admin');
    expect(Placement::visibleTo($this->tutorA->fresh())->count())->toBe(3);
});
