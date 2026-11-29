# ADR-0020 · Final evaluation screens, student report and matrix PDF (E13, E14, RF-PLA-08)

- **Status:** accepted (2026-11-29)
- **Spec:** RF-EVA-01…08, RF-INF-01…02, RF-PLA-08, §3, §8.3, §8.4, §10.2, §11.3, §13 C-10/C-11.
- **Builds on:** ADR-0007 (PDF), ADR-0019 (plan), ADR-0018 (reflections), ADR-0010 (flags).

## Evaluation (E13)

- Tab **Evaluación** of the placement file: `<livewire:evaluation.form :placement>`, behind `features.evaluation` (now `true` by default, `DUAL_FEATURE_EVALUATION`). Own tutor only (`EvaluationPolicy`); the admin never sees it on screen (C-10).
- Actions (`app/Domain/Evaluation/Actions`): `StartEvaluation` (needs the **active** plan; module rows are snapshots in plan order, one row per competency), `SaveEvaluation` (stores what was typed and the computed `competency_avg`, `company_grade`, `module_contribution` from `GradeCalculator`; instructor in force on the evaluation date, `InstructorOnDate`), `CompleteEvaluation` (every grade + appreciation + date; `EvaluationIncomplete` lists what is missing), `ReopenEvaluation`, `CloseEvaluation` (needs a `signed_evaluation` document of the same placement).
- A completed evaluation stays complete: saving it with a grade removed is refused; reopen it first.
- Status (§8.3): `ComputeStatus::forPlacement` now reads the evaluation (completed/closed → no longer `evaluacion_pendiente`; closed → `cerrado`). Every transition re-saves the placement.
- Tasks: `TaskActionCompleted(TaskType::Evaluation)` on complete and on close (idempotent); reopening puts the task back to pending.
- Plan editor: a module graded in the evaluation cannot leave the plan (`PlanChangeRejected::inEvaluation`); empty draft rows follow the plan. `SyncPlanModules` / `ReplacePlanContent` delete those rows before the module (FK `restrictOnDelete`).
- Closing: the signed ficha is uploaded **inside the confirmation dialog** (UX-04) and stored with `StoreDocument` as `signed_evaluation`. `DocumentPolicy::delete` refuses that document once the evaluation is closed.
- FK fallback: `2027_02_10_000001_ensure_plan_module_foreign_key_on_evaluation_module_grades` re-runs the conditional M8 FK migration (ADR-0007, "Merge notes").

## Official ficha PDF (RF-EVA-07)

- `EvaluationFicha::fromEvaluation()`; `pdf/evaluation/ficha.blade.php` now has the 3 sheets: 1 identification, 2 learning outcomes per plan module on the 0–10 grid + the 0·3·5·8·10 scale, 3 competencies + final grades + appreciation + signatures.
- **3 sheets = 4 A4 pages**, as the Excel prints them: sheet 3 continues on its own page with the header (images 7/8 of the original). The competency name now has its own row so that the bands get the whole width.
- `GET /tutor/placements/{placement}/evaluation.pdf` (`tutor.evaluation.pdf`): `Placement::visibleTo` (404) + `downloadPdf` (403), security log `evaluation_pdf_downloaded`, any status (the tutor prints it to sign).

## Student report (E14)

- `<livewire:reports.generate :placement>` at the top of the placement file, for whoever passes `PlacementPolicy::generateReport` (admin and own tutor), behind `features.evaluation`. Throttled to 3 requests per minute per user and placement.
- `GenerateStudentReport` job (`ShouldQueue`, `ShouldBeEncrypted`, ids only). When it runs it checks `generateReport` again, builds `StudentReport` (`BuildStudentReport`: cover, plan matrix, the 3 follow-ups, the evaluation only when completed/closed, optional reflections), renders `pdf/reports/student.blade.php` in the requester's language, stores it with `StoreDocument::storeGenerated()` (private disk, UUID name, file name without personal data), writes the activity log `student_report_generated` and the security log, completes the report task (`TaskActionCompleted(TaskType::Report)`) and mails `StudentReportReady` (queued, encrypted, only the student's name and a link).
- New document types `report` and `report_reflections` (`DocumentType::isGenerated()`): not offered in the upload form.

### Decision: reflections and the admin (C-10)

The spec lets the admin generate the report although they do not see the tutoring on screen (C-10 proposal), and makes reflections optional. The monthly reflections are the student's personal writing addressed to the tutor (ADR-0018: not even copied to the activity log). Including them in a document the admin can read would give the admin, through the back door, exactly what C-10 keeps from them, with no administrative need (minimisation, GDPR art. 5.1.c).

1. **The admin never gets the reflections**: the checkbox is not shown to them, and the job ignores `includeReflections` unless the requester is the placement's current tutor and may read the reflections (`GenerateStudentReport::mayIncludeReflections`). An admin who is also the tutor of that placement acts as its tutor.
2. Only **submitted** reflections are printed; drafts never leave the student.
3. A report with reflections is stored as `report_reflections`, which **only the current tutor** can see, download or delete (`DocumentVisibility`). The admin sees and downloads the reports without reflections (the follow-ups and the evaluation inside them are the C-10 exception the spec already accepts; every generation and download is logged).
4. **The student never sees the reports** (`report`, `report_reflections`): they contain the follow-ups and the evaluation, which §3 does not show to the student.

If the centre chooses option (b) of C-10 (no report for the admin), only `PlacementPolicy::generateReport` changes.

## Plan matrix PDF (RF-PLA-08)

- `pdf/plan-matrix.blade.php` (landscape, its own document) + shared table `pdf/partials/plan-matrix-table.blade.php` (also used by the report). Degrees printed as number + colour, planned months as "×", legend in both languages.
- `GET /placements/{placement}/plan/matrix.pdf` (`plan.matrix.pdf`, shared area): `visibleTo` (404) + `IndividualPlanPolicy::view` (own tutor; student with the active plan; never the admin). Button in the Plan tab.

## Pending

- RF-INF-03 (ZIP of all the reports of a cycle/year, PUEDE): not done.
- C-11 still open: `dual.grading.contribution_mode` stays `truncate`.
