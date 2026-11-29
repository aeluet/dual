# ADR-0010 · Phase switches in config('dual.features.*')

- **Status:** accepted (plan ADR-10, A-3)
- **Decision:** `planning`, `reflections`, `evaluation`, `purge` — all `false` in Phase 1 (env `DUAL_FEATURE_*`). `ComputeStatus` skips `plan_pendiente` when planning is off; navigation entries can declare `feature`. Turning planning on requires the A-3 data migration (create the plan task on running placements).
- **Update (E11, ADR-0019):** `planning` is now `true` by default. The A-3 data migration is `2026_12_11_100002` / `php artisan dual:enable-planning`.
