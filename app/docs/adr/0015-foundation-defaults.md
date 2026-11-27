# ADR-0015 · Defaults applied during the foundation sprint (plan §13)

- **Status:** accepted · 2026-11-27
- **C-13 `uncompromised()`:** behind `DUAL_PASSWORD_UNCOMPROMISED` (default `false`, i.e. only `min(12)`) until the DPO decides. `.env.example` sets it `true` for production; switch off if the DPO rejects it.
- **status is derived on every save:** `PlacementObserver::saving` sets `status = ComputeStatus::forPlacement()` (A-4). `dual:refresh-statuses` (E5) only has to re-save placements whose dates moved into a new state.
- **`placements.completed_at`** (not in spec §5.1) records when `IsComplete` became true, so `PlacementBecameComplete` fires exactly on the transition (and again only after becoming incomplete). Listeners must be idempotent.
- **`follow_ups.due_on` removed** (A-10): the date lives on the linked task (`task_id`). `follow_ups.closed_at` and `extra` (json, P-1) added.
- **Extra columns for parallel epics:** `students.match_name` (calendar matching key, §7.2), `companies.name_normalized` (A-9), `placements.imported_fields` (RF-EXP-02), `import_runs.cycle_id/failure/parsed_at`, `tasks.sequence`.
- **Cycle codes in `FixtureCyclesSeeder`** (PPFM, MEK, ARI, MKZ, AF, FMD, IEA) are provisional, dev only. WAG's Spanish alias `Desarrollo De Aplicaciones Web` is assumed (WAG is not in the `.xlsm` fixture).
- **trusted_proxies** not configured yet: set concrete IPs at deployment (SEC-02, P-9).
