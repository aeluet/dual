<?php

use App\Support\Logging\MaskPersonalData;
use Illuminate\Support\Facades\Log;

it('masks DNI/NIE and emails in strings', function () {
    expect(MaskPersonalData::string('Ikaslea 12345678Z (ane.ikaslea@example.com), X1234567L'))
        ->toBe('Ikaslea [DNI] (a•••@example.com), [DNI]');
});

it('redacts sensitive keys recursively', function () {
    expect(MaskPersonalData::array(['dni' => '12345678Z', 'nested' => ['email' => 'jon@x.eus', 'password' => 'x']]))
        ->toBe(['dni' => '[redacted]', 'nested' => ['email' => 'j•••@x.eus', 'password' => '[redacted]']]);
});

it('masks the security channel output (SEC-21)', function () {
    $path = storage_path('logs/security-test.log');
    @unlink($path);
    config(['logging.channels.security.driver' => 'single', 'logging.channels.security.path' => $path]);

    Log::channel('security')->info('login_failed', ['email' => 'ane@example.com', 'note' => 'dni 12345678Z']);

    $content = (string) file_get_contents($path);
    @unlink($path);
    expect($content)->toContain('a•••@example.com')->not->toContain('ane@example.com')->not->toContain('12345678Z');
});

it('masks e-mails with non-ASCII characters in full', function () {
    expect(MaskPersonalData::email('beñat.ortiz@imaltuna.com'))->toBe('b•••@imaltuna.com');
});
