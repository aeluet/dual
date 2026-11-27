<?php

use App\Domain\Placements\Models\Placement;
use App\Models\User;

/*
| The framework error views carry an inline <style> that the CSP blocks (found by the E2E axe/CSP
| suite). resources/views/errors/minimal.blade.php replaces them: same layout as login, translated.
*/
it('renders 403 and 404 pages without inline styles, translated, with a way back', function () {
    $student = User::factory()->student()->create();
    $other = Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();

    $notFound = $this->actingAs($student)->get(route('placements.show', $other))->assertNotFound();
    $notFound->assertSee(__('errors.404.title'))->assertSee(__('errors.back_home'));
    expect($notFound->getContent())->not->toMatch('/<style(?![^>]*nonce=)/i')->not->toMatch('/\sstyle\s*=/i');

    $forbidden = $this->actingAs($student)->get(route('placements.index'))->assertForbidden();
    $forbidden->assertSee(__('errors.403.title'));
    expect($forbidden->getContent())->not->toMatch('/<style(?![^>]*nonce=)/i');
});
