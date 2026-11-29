# ADR-0019 · Individual plan (E11): degree per IE, matrix, activation of features.planning

- **Status:** accepted (plan §8 E11, §13 default for P-3)
- **Context:** RF-PLA-01…08, RF-SEG-02, RF-CAT-05, A-3, spec §14 P-3 ("¿el grado 1–5 es por IE o por actividad?") was not decided before S9.

## Decisions

1. **P-3: the degree 1–5 is recorded per IE** (plan §13 default, what the spec says). `follow_up_outcomes(follow_up_id, plan_outcome_id, degree)`, UNIQUE per follow-up and IE; the FK to `plan_outcomes` is added by M6 (`2026_12_11_100001`). Activities carry no degree: in the matrix their cells only mark the planned months. Changing to "per activity" later = a new `follow_up_activities` table; the matrix structure (`MatrixActivityRow::planned`) would gain a `degrees` array.
2. **Only CLOSED follow-ups feed the matrix and the coverage** (`PlanDegrees`). A draft can still change. When two closed follow-ups fall in the same month, the later one wins. A follow-up held outside the periods adds its own month as a column (no degree is lost), without filling the gap.
3. **Matrix columns = months of `placement_periods`** (the real periods; gaps between periods are left out). Without periods, the placement `starts_on..ends_on`.
4. **Snapshots** (RF-CAT-05): `plan_modules.module_number_snapshot/module_name_snapshot`, `plan_outcomes.number_snapshot/text_snapshot` are copied when the item joins the plan; catalogue FKs are `nullOnDelete`. Deactivated catalogue items stay in plans; new selections only offer active ones.
5. **Editing rules:** the plan is editable while draft and also after activation (the tutor adjusts it), but a module/IE that already has a degree cannot leave the plan, and templates/copies (which replace the whole content) are refused once the plan has degrees. Activation requires ≥ 1 module, ≥ 1 IE per module and ≥ 1 activity per IE. `active` never goes back to `draft`.
6. **Activation** (`ActivatePlan`) re-saves the placement (ComputeStatus: `plan_pendiente → en_curso` via `StatusFacts::planActive`) and dispatches `TaskActionCompleted(TaskType::Plan)`; `SyncPlacementTasks` also closes the plan task when it is created for a placement whose plan is already active.
7. **Student view:** only the ACTIVE plan (a draft is the tutor's work in progress). Admin: never (C-10). Templates are personal (owner + cycle) and keep no months; "copy from another student" keeps them and only lists placements of the same cycle visible to the tutor.
8. **features.planning = true by default** (`DUAL_FEATURE_PLANNING`). A-3: `EnablePlanning` (data migration `2026_12_11_100002` + `php artisan dual:enable-planning [--dry-run]`) creates the plan task on complete, non-withdrawn, non-closed placements and re-derives statuses. Idempotent; does nothing with the flag off. Its due date follows `dual.tasks.plan` (start + 15 days), so on a running year it may be overdue at once (A-6 semantics, the tutor can move it).
9. **Coverage warning** (RF-PLA-05, DEBERÍA): shown in the Plan tab while the 3/3 is not closed and IE are unworked, and in the 3/3 form (IE not graded by the other closed follow-ups get an "aún sin valorar" chip).

## PDF (RF-PLA-08, E14)

`app(MatrixBuilder::class)->forPlan($plan): PlanMatrix` returns plain read-only objects (no Eloquent):
`months` (`MatrixMonth{start, key 'Y-m', label(), longLabel()}`), `modules[] → MatrixModuleRow{number, name, outcomes[] → MatrixOutcomeRow{number, text, degrees['Y-m' => 1..5|null], latestDegree, activities[] → MatrixActivityRow{description, plannedFrom, plannedTo, planned['Y-m' => bool]}}}`.
Colour of a degree: `PlanMatrix::degreeVariant($d)` (1–2 bad, 3 warn, 4–5 good), always printed with the number. The browser partial is `resources/views/planning/partials/matrix.blade.php`; a PDF template under `resources/views/pdf/` can iterate the same structure.
