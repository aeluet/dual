# ADR-0003 · UI: Blade + Livewire 3 + Alpine, no Filament

- **Status:** accepted (plan ADR-03, C-16)
- **Decision:** Blade components + Livewire 3 full-page components. Filament is not used: it depends on Alpine features (inline expressions with arrow functions, `x-html`) that the CSP evaluator of ADR-0004 does not support.
- **Shared components:** `App\Livewire\Shared\DataTable`, `<x-confirm-dialog>`, `<x-tabs>`, `<x-status-chip>`, `<x-form.input>`, `<x-form.error-summary>` (see docs/CONVENTIONS.md).
