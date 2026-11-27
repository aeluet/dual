<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| M5 / SEC-02 · ADR-0017: X-Forwarded-* is only honoured from the proxies listed in
| TRUSTED_PROXIES (config dual.security.trusted_proxies), never from "*".
*/

beforeEach(function () {
    Route::get('/_test/ip', fn (Request $request) => $request->ip());
});

function ipSeenFrom(string $remote): string
{
    return (string) test()->withServerVariables(['REMOTE_ADDR' => $remote])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.7'])
        ->get('/_test/ip')->getContent();
}

it('trusts the forwarded IP only from a listed proxy', function () {
    config(['dual.security.trusted_proxies' => '10.0.0.1, 10.0.0.9']);

    expect(ipSeenFrom('10.0.0.1'))->toBe('203.0.113.7')
        ->and(ipSeenFrom('10.0.0.9'))->toBe('203.0.113.7')
        ->and(ipSeenFrom('192.0.2.50'))->toBe('192.0.2.50');
});

it('trusts no proxy by default nor with "*"', function (?string $proxies) {
    config(['dual.security.trusted_proxies' => $proxies]);

    expect(ipSeenFrom('192.0.2.50'))->toBe('192.0.2.50');
})->with([null, '', '*', '**']);
