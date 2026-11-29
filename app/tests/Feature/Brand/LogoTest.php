<?php

use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Models\User;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Database\Seeders\EvaluationCompetencySeeder;

/*
| Spec §11.3: official logos (colour on white, white on navy), institutional footer with
| Eusko Jaurlaritza + FP Euskadi, and the same images in the PDF header (ADR-0007, ADR-0013).
*/

it('serves the official logo files from public/images/brand, identical to the source files', function (string $file) {
    expect(public_path('images/brand/'.$file))->toBeFile()
        ->and(md5_file(public_path('images/brand/'.$file)))->toBe(md5_file(resource_path('images/brand/'.$file)));
})->with(['logo-color.png', 'logo-white.png', 'eusko-jaurlaritza.png', 'fp-euskadi.png']);

it('shows the white logo on the navy login header and the institutional footer', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('images/brand/logo-white.png', false)
        ->assertSee('alt="Miguel Altuna LHII"', false)
        ->assertSee('images/brand/eusko-jaurlaritza.png', false)
        ->assertSee('images/brand/fp-euskadi.png', false)
        ->assertSee(__('ui.footer.eusko_jaurlaritza'))
        ->assertDontSee('CC BY');
});

it('shows the colour logo in the app header, inside the home link with its aria-label', function () {
    $user = User::factory()->create();
    $user->assignRole('tutor');

    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

    expect($html)->toMatch('/<a [^>]*aria-label="'.preg_quote(e(__('nav.home_logo')), '/').'"[^>]*>\s*<img src="[^"]*images\/brand\/logo-color\.png"\s+alt="Miguel Altuna LHII"/');
});

it('embeds the official logos as images in the PDF header', function () {
    $this->seed(EvaluationCompetencySeeder::class);

    $pdf = app(PdfRenderer::class)->render(new PdfDocument(
        'pdf.evaluation.ficha', ['ficha' => EvaluationFicha::sample()], 'Ebaluazio fitxa', 'eu',
    ));

    expect(substr_count($pdf, '/Subtype /Image'))->toBeGreaterThanOrEqual(3);
});
