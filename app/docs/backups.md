<!-- markdownlint-disable MD013 -->
# Backups and restore test (RF-RET-06, RNF-04, ADR-0023)

This procedure is for the people who run the server. The application checks what they declare with `php artisan dual:backup-check`.

## 1. What is backed up

| What | Where | Notes |
|---|---|---|
| MySQL database | `mysqldump --single-transaction --routines` of the app database | Holds the DNIs encrypted: the backup is useless without `APP_KEY`. |
| Private documents | `storage/app/private/documents` | Placement documents and generated reports. |
| `.env` (keys) | **separately**, in the centre's secrets vault | `APP_KEY` and `DNI_HASH_KEY` never go in the same file as the data. Without them no backup can be restored. |

Not backed up:

- `storage/app/private/imports`: emptied after every import.
- `storage/app/private/archives`: temporary ZIPs (72 h).
- caches, sessions, `public/build`.

## 2. Frequency, rotation and encryption

- **Daily**, at night (after `dual:purge`, scheduled at 04:45).
- **Rotation ≤ 35 days:** the oldest copy is deleted when the new one is made. Keep at most 35 dailies and **no** weekly or monthly copies beyond 35 days. With longer copies, a purged student would come back with any restore and RF-RET-02 would not hold.
- **Encrypted** at rest (e.g. `restic`/`borg` repository with a key, or `gpg` on the dump), and in transit to a second site **inside the EU** (RNF-05, P-9).
- Who can read the copies: the operators of the centre only, with access logged.

Example with restic (adapt to the real hosting):

```bash
# /etc/cron.d/dual-backup — 05:15 every day
mysqldump --single-transaction dual > /var/backups/dual/dual.sql
restic -r "$RESTIC_REPOSITORY" backup /var/backups/dual/dual.sql /srv/dual/storage/app/private/documents
restic -r "$RESTIC_REPOSITORY" forget --keep-daily 35 --prune   # rotation ≤ 35 days
rm -f /var/backups/dual/dual.sql
```

## 3. Quarterly restore test

Every quarter (January, April, July, October), on a **separate machine that is not production** and is deleted afterwards:

1. Restore the last copy: the database and `storage/app/private/documents`.
2. Put the production `.env` keys (`APP_KEY`, `DNI_HASH_KEY`) on that machine only. Set `MAIL_MAILER=log` and `QUEUE_CONNECTION=sync`.
3. Check:
   - `php artisan migrate:status`: no pending migration;
   - log in as an admin and open the file of a placement: data, documents and a document download;
   - search a student by DNI (checks `DNI_HASH_KEY`);
   - `php artisan dual:purge --dry-run`: it runs.
4. Write down the date, the copy used, who did it and the result in the centre's register.
5. Destroy the test machine and its data.
6. In production, update `DUAL_BACKUP_LAST_RESTORE_TEST=YYYY-MM-DD` and run `php artisan config:cache`.

## 4. Declaring the configuration (`.env`)

```dotenv
DUAL_BACKUP_RETENTION_DAYS=35        # 1-35
DUAL_BACKUP_ENCRYPTED=true
DUAL_BACKUP_LAST_RESTORE_TEST=2027-01-15
```

`php artisan dual:backup-check` runs every Monday at 06:30. It fails (exit 1, `backup_check` in the security log) if:

- the rotation is longer than 35 days;
- the backups are not declared as encrypted;
- the last restore test is missing or older than 92 days.

## 5. After a purge

The purge (ADR-0021) deletes the data in production at once. The backups lose them as they rotate, at most 35 days later. The centre's register of processing activities should state this delay.
