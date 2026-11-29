<!-- markdownlint-disable MD013 -->
# ADR-0022 · Report ZIP per cycle/year and the student data export (E15)

- **Status:** accepted (2026-11-29). The inclusion of reflections in the export is **pending the DPO/centre**.
- **Spec:** RF-INF-03, RF-RET-03, SEC-18, SEC-20, SEC-22, SEC-28, §13 C-6, C-10.
- **Builds on:** ADR-0020 (report, reflections and the admin), ADR-0007 (PDF), ADR-0021 (retention).

## Admin screen `admin.retention.index` (`/admin/retention`)

- **Admin only**: `PurgeRunPolicy::viewAny` and `ReportArchivePolicy`. Menu entry "Conservación y archivo" (`config/navigation/retention.php`).
- It shows:
  - the purge status (flag, pending DPO), the rules in force and the last 5 `purge_runs`;
  - the list of placements whose retention ends within `notice_days`, with a "prepare the ZIP" button per cycle/year;
  - the form to request any ZIP and the list of ZIPs with their expiry.
- The purge is **never** started from the web.

## RF-INF-03 · ZIP of the reports

- `RequestReportArchive` creates a `report_archives` row (`pending`) and queues `BuildReportArchive`. A cycle/year with no placements is refused. If a `pending` ZIP already exists for that cycle/year, it is reused. Requests are throttled to 5 per 5 minutes per admin.
- `BuildReportArchive` is a queued job (`ShouldBeEncrypted`, ids only). When it runs it checks `ReportArchivePolicy::create` again. Then, for each placement of the cycle/year:
  - it takes the **latest `report` document**. If there is none, it generates one (`BuildStudentReport`, **without reflections**) and stores it with `StoreDocument::storeGenerated()`. That document is audited (`student_report_generated` with `archive_id`), but it does **not** complete the tutor's report task;
  - it adds the latest **signed evaluation ficha** (C-6: that is what the centre must archive);
  - it **never** adds `report_reflections` documents (ADR-0020).
- The ZIP is built with `ZipArchive` in a temp file and stored on the new **private disk `archives`** (`storage/app/private/archives`, UUID name). It expires after `dual.report_archives.ttl_hours` (72). `dual:prune-report-archives` (daily) deletes expired ZIPs, and failed or stuck rows.
  - Entries: `<cycle-year>/<student-slug>-<placement id>-txostena.pdf` and `…-ebaluazioa-sinatua.pdf`. Inside the ZIP the student's name is needed to archive it; the stored file and the download name (`txostenak-<cycle>-<year>.zip`) carry none.
- `ReportArchiveReady` is a queued, encrypted mail with no personal data: cycle, year, hours and a link to the screen.
- Downloads go only through `ReportArchiveDownloadController` (`admin.retention.archives.download`): `ReportArchivePolicy::download` (admin, ready, not expired; 403 otherwise), audit `report_archive_downloaded` and security log, `Cache-Control: no-store`.

## SEC-28 · Export of a student's data

- In the placement file (data tab) the admin sees **"Exportar los datos del alumno"**: two plain `POST` forms (JSON / PDF) with CSRF and no JavaScript, behind `StudentPolicy::export` (admin only). Route: `admin.retention.students.export`, throttled to 10 per minute.
- `BuildStudentDataExport` covers the student across **all** their placements:
  - student data (DNI decrypted: it is their own data) and account;
  - each placement with its company, tutors, instructors (name and position only), periods, imported columns (`raw_import`), plan, follow-ups with degrees, evaluation, documents (metadata only), invitations (no token) and `purge_after`.
- The JSON and the PDF (`pdf.retention.student-export`, which renders the same array recursively) are built **in memory and streamed as an attachment** (`no-store`). They are never written to any disk. The file name is `datuak-<student id>-<date>.(json|pdf)`.
- Audit: `activity_log` `student_data_exported` (subject = student, property `format`) and the security event `student_data_exported` (ids + format).

### Decision pending: reflections in the export

- Right of access (GDPR art. 15) covers **all** the data of the data subject, and the monthly reflections are the student's own writing. The export therefore includes them by default (`dual.retention.export_includes_reflections`, `DUAL_EXPORT_INCLUDES_REFLECTIONS=true`).
- This is the only place where the admin gets the reflections (C-10/ADR-0020 keep them off the screen). It is a deliberate, audited act to answer a rights request.
- If the DPO or the centre prefer that the tutor hands them over, set the switch to `false`: the export then has `reflections: null`.

## Consequences

- A new disk `archives` in `config/filesystems.php`. Backups may skip it: the ZIPs are temporary.
- Nothing new for tutors and students: every route is admin-only (authorization tests `tests/Authorization/RetentionAccessTest.php`).
