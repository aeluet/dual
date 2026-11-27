# ADR-0012 · Encrypted DNI and phones + HMAC blind index with DNI_HASH_KEY

- **Status:** accepted (plan ADR-12, SEC-12)
- **Decision:** `students.dni` and `instructors.phone` use the `encrypted` cast. `students.dni_hash = HMAC-SHA256(Dni::normalize(dni), DNI_HASH_KEY)` (UNIQUE), computed in `Student::saving`. Look-ups: `Student::query()->whereDni($dni)` / `Student::findByDni()`. `import_rows.payload` is `encrypted:array`. `DNI_HASH_KEY` must exist and differ from `APP_KEY` (checked at boot, `EnsureRequiredKeys`). Rotating `APP_KEY` requires re-encrypting the columns but never breaks uniqueness.
