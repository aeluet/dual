<?php

/* E15 · RF-RET-06: `dual:backup-check` fails (exit 1) when the declared configuration is not compliant. */

it('fails with the defaults of .env.example (no encryption, no restore test yet)', function () {
    config(['dual.backups.encrypted' => false, 'dual.backups.last_restore_test' => null]);

    $this->artisan('dual:backup-check')->expectsOutputToContain('FAIL')->assertFailed();
});

it('succeeds with a compliant declared configuration', function () {
    config(['dual.backups.retention_days' => 35, 'dual.backups.encrypted' => true, 'dual.backups.last_restore_test' => now()->subDays(10)->toDateString()]);

    $this->artisan('dual:backup-check')->expectsOutputToContain('Backup configuration OK')->assertSuccessful();
});
