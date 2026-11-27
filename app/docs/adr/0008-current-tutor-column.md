# ADR-0008 · Current tutor denormalised in placements.tutor_id

- **Status:** accepted (plan ADR-08)
- **Decision:** `placements.tutor_id` (indexed with `status`) is the current tutor; `placement_tutors` keeps the history (`from_date`/`to_date`). `Placement::scopeVisibleTo()` and policies use only `tutor_id`. `tutor_id` is not mass assignable: E6's `AssignTutor` must update both in one transaction.
