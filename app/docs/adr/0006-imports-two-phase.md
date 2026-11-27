# ADR-0006 · Imports in two phases (parse → preview → apply)

- **Status:** accepted (plan ADR-06, A-2)
- **Decision:** upload to the private `imports` disk → `ParseImportJob` writes one `import_rows` row per Excel row (payload `encrypted:array`, because it contains DNI) → Livewire preview with filters → `ApplyImportJob` applies in a transaction. The `import_runs`/`import_rows` tables and enums (`ImportKind`, `ImportRunStatus`, `ImportRowAction`, `ImportRowStatus`, `ImportRowResolution`) exist since E1; parsers and jobs are E2–E4.
