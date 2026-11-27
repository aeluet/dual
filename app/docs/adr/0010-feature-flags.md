# ADR-0010 · Phase switches in config('dual.features.*')

- **Status:** accepted (plan ADR-10, A-3)
- **Decision:** `planning`, `reflections`, `evaluation`, `purge` — all `false` in Phase 1 (env `DUAL_FEATURE_*`). `ComputeStatus` skips `plan_pendiente` when planning is off; navigation entries can declare `feature`. Turning planning on requires the A-3 data migration (create the plan task on running placements).
