<?php

use App\Domain\Documents\Models\Document;
use App\Domain\Identity\Actions\SendStudentAccess;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Livewire\Documents\Panel;
use App\Livewire\StudentAccess\Button;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| E7/E8 routes × role → HTTP status (SEC-10, plan §11).
*/
function routeActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

it('applies the role matrix to the E7/E8 screens', function (string $role, string $route, int $status) {
    $this->actingAs(routeActor($role))->get(route($route))->assertStatus($status);
})->with([
    ['tutor', 'tutor.tasks.index', 200],
    ['admin', 'tutor.tasks.index', 403],
    ['student', 'tutor.tasks.index', 403],
    ['tutor', 'tutor.student-access.index', 200],
    ['admin', 'tutor.student-access.index', 403],
    ['student', 'tutor.student-access.index', 403],
    ['admin', 'admin.tasks.index', 200],
    ['tutor', 'admin.tasks.index', 403],
    ['student', 'admin.tasks.index', 403],
]);

it('lets an activated student see only their own data (§12.3-4)', function () {
    Notification::fake();
    Storage::fake('documents');

    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->for(Student::factory()->state(['email' => 'ane@example.com']))->create();
    $issued = app(SendStudentAccess::class)($placement, $tutor);
    $this->post($issued->url, ['password' => 'ikaslearen pasahitz luzea', 'password_confirmation' => 'ikaslearen pasahitz luzea']);

    $student = User::query()->where('email', 'ane@example.com')->firstOrFail();
    expect($student->active)->toBeTrue()->and($student->isStudent())->toBeTrue();

    $own = Document::factory()->create(['placement_id' => $placement->id]);
    Storage::disk('documents')->put($own->path, '%PDF-1.4');
    $other = Placement::factory()->tutoredBy($tutor)->create();
    $foreign = Document::factory()->create(['placement_id' => $other->id]);
    Storage::disk('documents')->put($foreign->path, '%PDF-1.4');

    $this->actingAs($student);
    $this->get(route('documents.download', $own))->assertOk();
    $this->get(route('documents.download', $foreign))->assertNotFound(); // B7
    $this->get(route('tutor.tasks.index'))->assertForbidden();
    $this->get(route('tutor.student-access.index'))->assertForbidden();
    $this->get(route('admin.tasks.index'))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();

    Livewire::actingAs($student)->test(Panel::class, ['placement' => $placement])->assertOk();
    Livewire::actingAs($student)->test(Panel::class, ['placement' => $other])->assertForbidden();
    Livewire::actingAs($student)->test(Button::class, ['placement' => $other])->assertForbidden();
    expect(Placement::visibleTo($student)->pluck('id')->all())->toBe([$placement->id]);
});
