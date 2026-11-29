<!-- markdownlint-disable MD013 -->
# ADR-0021 · Retention and purge, blocked until the DPO approves (E15)

- **Status:** accepted for development; **production activation PENDING the DPO minutes** (2026-11-29)
- **Spec:** RF-RET-01…05, SEC-21, SEC-25, SEC-26, §6.4, §12.2, §13 C-6, C-7, P-5; plan §9 E15, A-7.
- **Builds on:** ADR-0010 (feature flags), ADR-0012 (encryption), ADR-0020 (reports).

## Context

The centre decided to delete everything 2 years after the end of the academic year (RF-RET-01).
Three points are still open and **block the real purge in production** (plan §13):

- **C-6:** the signed evaluation ficha may have to be kept longer by education rules. The app is not the official archive.
- **C-7:** companies are never deleted, but a company that is a natural person (NIF/NIE) is personal data.
- **P-5:** when do the 2 years start? Are instructors deleted?

## Decision

Everything is implemented, but the real deletion is behind `dual.features.purge` (`DUAL_FEATURE_PURGE`, **`false` by default**).

### Commands (`app/Console/Commands`, schedule in `routes/console.php`)

| Command | When | What it does |
|---|---|---|
| `dual:purge --dry-run` | monthly (day 1, 04:45) while the flag is off | Lists the placements that would be purged (id, cycle, year, dates) and what would be deleted with each one (counts). It never prints names or DNIs and changes no data. It writes one `purge_runs` row (`dry_run`) and a `purge_dry_run` security event. |
| `dual:purge` | daily 04:45, only with the flag on | Real purge. Refused (exit 1, `purge_refused` in the security log) without the flag, and on the **first real run** without `--confirm-first-run` (C-6: the first deletion is a human decision). |
| `dual:purge --recompute-dates` | by hand | Recomputes every `purge_after` after changing the start point (P-5) or `retention_years`. |
| `dual:purge-notice` | daily 04:30 | RF-RET-03: it mails the active admins `notice_days` (30) days before, and marks `placements.purge_notified_at`. It does nothing while the flag is off, because nothing will be deleted. |

### Which placements (`Retention\Actions\PurgeCandidates`)

- `purge_after` is computed on save by `ComputePurgeAfter::forPlacement()` (A-7). `PurgeCandidates::fillMissingDates()` fills any NULL value before a notice or a real run.
- **Eligible** = `purge_after <= today` **and** a notice sent at least `notice_days` ago. The purge never deletes a placement whose list the admin has not had for 30 days. If the flag is turned on late, the first notices go out and the deletions start 30 days later.

### What is deleted (`Retention\Actions\PurgeExpiredData`)

Each placement is purged in **its own transaction**. The deletes are query-builder deletes, so no model events fire and no new audit rows are written about the data being deleted. The order follows the foreign keys (`evaluation_module_grades.plan_module_id` is `restrictOnDelete`):

1. Audit rows (`activity_log`): those whose subject is the placement or one of its children (tutor/instructor history, documents, follow-ups, plan, evaluation, reflections, tasks), those with `properties.placement_id`, those whose subject is the student, and those caused by the student's account.
2. Evaluation and grades, then follow-ups and degrees, tasks, reflections, then the plan with its modules, IE and activities.
3. Documents (the rows). The **files are deleted after the commit**, so a rollback never leaves a row without its file.
4. Periods, tutor and instructor history, invitations, the `import_rows` whose target is the placement, and finally the placement.
5. The **student** and their **account** (user, roles, sessions, reset tokens, invitations), only when no other placement of the student is left. A user who also has a staff role is never deleted.
6. **Instructors** referenced only by the purged placement (no placement, follow-up or evaluation left) are deleted (RF-RET-05/P-5). `dual.retention.instructors = keep` disables this.
7. **Natural-person companies** with no placement left (C-7): the identifier becomes `SEUD-<id>` and `companies.pseudonymised_at` is set. The name is kept, and the audit rows that held the old NIF are deleted (`PseudonymiseCompany`). `dual.retention.natural_person_companies = keep` disables this.
8. Student import runs (`placements`, `calendar`) older than `import_runs_months` (36) are deleted with their rows (they hold DNIs) and their stored file (spec §7, SEC-25). Catalogue imports hold no personal data and are kept.

A second run finds nothing and changes nothing (**idempotent**). If one placement fails, the others still run; the run ends as `failed` and the command exits 1.

### Companies are never deleted (RF-RET-04)

- At database level, `placements.company_id` and `instructors.company_id` are `restrictOnDelete`.
- At model level, `Company::deleting` throws `CompanyDeletionForbidden`, even for an unused company.
- `CompanyPolicy` has no `delete` ability.
- `tests/Feature/Retention/PurgeTest.php` checks all three, and checks that the purge never deletes a company.

### Logs

All logging goes through the `security` channel, with ids and counts only: `purge_dry_run`, `purge_refused`, `purge_started`, `purge_placement`, `purge_run`, `purge_failed`, `purge_placement_failed`, `purge_file_delete_failed`, `purge_notice_sent`, `purge_dates_recomputed`. `purge_runs` keeps the history (shown on the admin screen).

## Defaults pending the DPO (`config/dual.php` → `retention`)

| Key | Default (spec proposal) | Alternatives | Open point |
|---|---|---|---|
| `retention_years` | 2 | — | RF-RET-01 |
| `retention.anchor` (`DUAL_RETENTION_ANCHOR`) | `academic_year_end` | `placement_end` (+ `dual:purge --recompute-dates`) | P-5 |
| `retention.notice_days` | 30 | — | RF-RET-03 |
| `retention.instructors` (`DUAL_RETENTION_INSTRUCTORS`) | `delete` | `keep` | RF-RET-05 / P-5 / C-8 |
| `retention.natural_person_companies` (`DUAL_RETENTION_NATURAL_PERSON_COMPANIES`) | `pseudonymise` | `keep` | C-7 |
| `retention.import_runs_months` | 36 | — | spec §7 |
| `features.purge` (`DUAL_FEATURE_PURGE`) | `false` | `true` after the DPO minutes | C-6 |

## Activation checklist (production)

1. DPO minutes that confirm C-6, C-7 and P-5 (and the values above).
2. Backups rotate in ≤ 35 days (ADR-0023, `dual:backup-check`).
3. `DUAL_FEATURE_PURGE=true`. Wait for the first `dual:purge-notice`, then 30 days.
4. The admin downloads the report ZIPs of every listed cycle/year (ADR-0022) and archives them officially.
5. By hand: `php artisan dual:purge --dry-run`, check the list, then `php artisan dual:purge --confirm-first-run`. From then on the daily schedule runs it.

## Consequences

- Without the flag nothing is ever deleted; the monthly dry-run leaves a trace of what would be.
- The security log keeps ids for 90 days (`config/logging.php`), with no personal data.
- Two schema additions: `placements.purge_notified_at` and `companies.pseudonymised_at` (migration `2027_03_15_000001_create_retention_tables`).
