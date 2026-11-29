# ADR-0021 · Weekly digest (RF-TAR-07) and bulk Excel exports (E16)

- **Status:** accepted (E16)
- **Context:** Phase 3 (plan §9 E16). RF-TAR-07 (PUEDE) asks for a Monday e-mail with the week's tasks; RF-LST-03 already exported the filtered list synchronously; the admin needs bigger exports (tutor workload, status per cycle) without blocking the request and without leaking personal data (SEC-18/20/21/22, M2).

## Weekly digest

- `dual:weekly-digest` (`SendWeeklyDigests` → `BuildDigestCounts`), scheduled with `weeklyOn(config('dual.digest.day'), config('dual.digest.time'))` in `config('dual.digest.timezone')`: **Monday 07:30 Europe/Madrid** by default (spec §6.4 said 07:00; it runs after `dual:task-reminders` at 07:00 so the two e-mails do not cross). Env: `DUAL_DIGEST_DAY|TIME|TIMEZONE`.
- Recipients: active users with the tutor role and `users.weekly_digest = true` (new column, default on). Opt-out on the tutor screen "Jakinarazpenak / Avisos", linked from "Mis tareas" (no menu entry: the tutor top bar would wrap) (`tutor.digest.preferences`, `UserPolicy::updatePreferences` = only oneself). There was no notification preference before; the RF-TAR-06 reminders stay mandatory.
- Content (same scope as RF-TAR-06: tasks assigned to the tutor of placements not withdrawn/closed), disjoint by task type: tasks overdue / due this week (to Sunday), follow-ups overdue / due in `follow_up_days` (14), final evaluations overdue or due in `evaluation_days` (14). **Counts only + a link to "Mis tareas"**: no student names (stricter than SEC-22 allows, because a digest would list many students).
- Nothing pending → nothing sent. Idempotent per ISO week: the `weekly_digests (user_id, week_start)` unique row is claimed with `insertOrIgnore` before notifying, so repeated runs or two servers never send twice. The notification is queued and encrypted; language = the recipient's locale (same pattern as `SendTaskReminders`).

## Bulk exports

- Kinds (`ExportKind`): `placements` (the list with the filters of "Mis alumnos"), `tutor_workload` (per tutor: cycles, placements by status and modality, pending/overdue tasks, plus a "no tutor" row), `cycle_status` (per cycle: tasks pending/overdue/done, follow-ups pending/open/closed, evaluations none/draft/completed/closed). Admin only (`DataExportPolicy`); screen "Esportazioak / Exportaciones" (`admin.exports.index`).
- **Columns: no DNI, no phones, no e-mails** — names, codes, dates, statuses and counts only. Nothing in the spec requires them, so no exception is needed.
- The list from "Mis alumnos" is downloaded at once up to `dual.exports.sync_max_rows` (500) rows; above that, and always from the exports screen, `RequestExport` creates a `data_exports` row and dispatches `GenerateExport` (queued, `ShouldBeEncrypted`, only the id travels). The job re-checks that the requester is still an active admin, renders the headings in their language and stores the file on the private `exports` disk under a random UUID. It then sets `expires_at = now + ttl_hours` (72) and e-mails `ExportReady` (no attachment, a link only).
- `filters` are stored with the `encrypted:array` cast (a search may be a DNI). Download: `admin.exports.download`, someone else's export → 404, not ready/expired → 403, `Cache-Control: private, no-store`. `dual:purge-exports` (hourly) deletes expired files and marks the row `expired` (the row stays as the audit trail).
- Audit: `AuditExport` writes every step (`export_requested`, `export_generated`, `export_downloaded`, `export_denied`, `export_failed`, `export_expired`) to the activity log (`exports`) and the `security` channel, with ids, kind, row count and the **names** of the filters in use, never their values.
- Formula injection: every cell through `SafeCell::row()` plus the `FormulaSafeValueBinder` (ADR-0017 M2).
- Not here: the ZIP of reports (RF-INF-03) belongs to another epic.

## Consequences

- New tables `weekly_digests`, `data_exports`; new columns on `users`; new disk `exports` in `config/filesystems.php`.
- `Placements\Index::export` returns `?BinaryFileResponse` (null when queued); still allow-listed in `LivewirePublicMethodsTest`.
