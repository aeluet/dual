<!-- markdownlint-disable MD013 -->
# ADR-0025 · Backups: rotation ≤ 35 days and quarterly restore test (E15, RF-RET-06)

- **Status:** accepted (2026-11-29). The real infrastructure is pending (P-9: hosting in the EU).
- **Spec:** RF-RET-06, RNF-04, SEC-26; plan §12.
- **Procedure:** [`docs/backups.md`](../backups.md).

## Context

A purged record must also disappear from the backups. Otherwise the purge (ADR-0023) is not effective. The spec requires:

- daily encrypted backups;
- rotation ≤ 35 days;
- a restore test every quarter.

The app cannot see or test the real backups: they belong to the hosting, which is not decided yet (P-9).

## Decision

1. The procedure is documented in `docs/backups.md`: what is backed up, the rotation, encryption, where the backups are kept, how to restore, and the quarterly test with its record.
2. The operators declare the configuration in the environment, and the app checks it:
   - `DUAL_BACKUP_RETENTION_DAYS`: rotation, 1–35 (`dual.backups.max_retention_days`);
   - `DUAL_BACKUP_ENCRYPTED`: `true` when the backups are encrypted;
   - `DUAL_BACKUP_LAST_RESTORE_TEST`: date (`Y-m-d`) of the last successful restore test. It must be ≤ 92 days old.
3. `php artisan dual:backup-check` validates those values (`Retention\Support\BackupCheck`):
   - it prints a table and exits 1 if anything fails;
   - it writes a `backup_check` security event with the failed checks;
   - it is scheduled weekly (Monday 06:30), so a stale restore test shows up as a failed scheduled task.
4. The defaults of `.env.example` **fail** on purpose (not encrypted, no restore test). An environment is not compliant until someone declares it.

## Consequences

- RF-RET-06 is satisfied by procedure plus declaration. Nobody can verify it automatically until the hosting is known.
- The purge should only be enabled (ADR-0023) when `dual:backup-check` passes in production.
