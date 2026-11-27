<?php

use App\Domain\Placements\Actions\ComputePurgeAfter;
use Carbon\CarbonImmutable;

it('adds the retention years to the end of the academic year (A-7)', function () {
    $compute = new ComputePurgeAfter(retentionYears: 2);

    expect($compute(CarbonImmutable::parse('2027-06-30'))?->toDateString())->toBe('2029-06-30');
});

it('handles leap days', function () {
    $compute = new ComputePurgeAfter(retentionYears: 1);

    expect($compute(CarbonImmutable::parse('2028-02-29'))?->toDateString())->toBe('2029-02-28');
});

it('returns null without an academic year end', function () {
    expect((new ComputePurgeAfter(retentionYears: 2))(null))->toBeNull();
});

it('reads retention from config', function () {
    config(['dual.retention_years' => 3]);

    expect(app(ComputePurgeAfter::class)(CarbonImmutable::parse('2027-06-30'))?->toDateString())->toBe('2030-06-30');
});
