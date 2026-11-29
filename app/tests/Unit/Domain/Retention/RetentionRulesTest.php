<?php

use App\Domain\Placements\Actions\ComputePurgeAfter;
use App\Domain\Retention\Actions\PseudonymiseCompany;
use App\Domain\Retention\Support\BackupCheck;
use App\Domain\Shared\Normalizers\Cif;
use Carbon\CarbonImmutable;

/*
| E15 · rules without the database: purge date (RF-RET-01, P-5), pseudonym (C-7) and the declared
| backup configuration (RF-RET-06).
*/

it('purges 2 years after the end of the academic year by default', function () {
    expect((new ComputePurgeAfter(2))(CarbonImmutable::parse('2027-06-30'))->toDateString())->toBe('2029-06-30')
        ->and((new ComputePurgeAfter(2))(CarbonImmutable::parse('2028-02-29'))->toDateString())->toBe('2030-02-28')
        ->and((new ComputePurgeAfter(2))(null))->toBeNull()
        ->and(ComputePurgeAfter::anchor())->toBe('academic_year_end');
});

it('only accepts the two documented anchors', function () {
    config(['dual.retention.anchor' => 'placement_end']);
    expect(ComputePurgeAfter::anchor())->toBe('placement_end');

    config(['dual.retention.anchor' => 'whatever']);
    expect(ComputePurgeAfter::anchor())->toBe('academic_year_end');
});

it('uses a pseudonym that fits the column and is not a natural person identifier', function () {
    $pseudonym = PseudonymiseCompany::pseudonym(123456789);

    expect(strlen($pseudonym))->toBeLessThanOrEqual(16)
        ->and(Cif::isNaturalPerson($pseudonym))->toBeFalse();
});

it('passes the backup check with rotation ≤ 35 days, encryption and a recent restore test', function () {
    config(['dual.backups' => [
        'retention_days' => 30, 'max_retention_days' => 35, 'encrypted' => true,
        'last_restore_test' => '2026-10-01', 'restore_test_max_days' => 92,
    ]]);

    $results = BackupCheck::run(CarbonImmutable::parse('2026-11-29'));

    expect(collect($results)->every(fn (array $r) => $r['ok']))->toBeTrue();
});

it('fails the backup check on long rotation, no encryption or an old/missing restore test', function (array $override, string $failing) {
    config(['dual.backups' => array_merge([
        'retention_days' => 30, 'max_retention_days' => 35, 'encrypted' => true,
        'last_restore_test' => '2026-10-01', 'restore_test_max_days' => 92,
    ], $override)]);

    $failed = collect(BackupCheck::run(CarbonImmutable::parse('2026-11-29')))->reject(fn (array $r) => $r['ok'])->pluck('check')->all();

    expect($failed)->toBe([$failing]);
})->with([
    'rotation 36 days' => [['retention_days' => 36], 'rotation'],
    'rotation 0 days' => [['retention_days' => 0], 'rotation'],
    'not encrypted' => [['encrypted' => false], 'encryption'],
    'restore test too old' => [['last_restore_test' => '2026-08-01'], 'restore_test'],
    'restore test missing' => [['last_restore_test' => null], 'restore_test'],
    'restore test garbage' => [['last_restore_test' => 'yesterday'], 'restore_test'],
]);
