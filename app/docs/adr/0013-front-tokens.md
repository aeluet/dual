# ADR-0013 · Vite + Tailwind 4 with brand tokens

- **Status:** accepted (plan ADR-13, spec §11)
- **Decision:** tokens in `resources/css/tokens.css` (`@theme`), base components in `resources/css/app.css` (`.btn-*`, `.field-*`, `.chip-*`, `.card`, `.alert`, `dialog.modal`). Accessibility-adjusted colours (`brand-cyan-text`, `good-text`, `warn`) pending the image manager (C-1…C-3). Font stack `Calibri, Carlito, "Segoe UI", Arial` with Carlito (OFL) self-hosted as Latin-subset WOFF2 (`resources/fonts/carlito/`), TTF kept for PDFs.
- **Provisional:** no official logo files were available → text logo `<x-logo>` (navy on white, white/cyan on navy). Replace with `logo-color.png` / `logo-white.png` when received (spec §11.3).
- Sample page: `/dev/styleguide` (local only).
