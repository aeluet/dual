# ADR-0013 · Vite + Tailwind 4 with brand tokens

- **Status:** accepted (plan ADR-13, spec §11)
- **Decision:** tokens in `resources/css/tokens.css` (`@theme`), base components in `resources/css/app.css` (`.btn-*`, `.field-*`, `.chip-*`, `.card`, `.alert`, `dialog.modal`). Accessibility-adjusted colours (`brand-cyan-text`, `good-text`, `warn`) pending the image manager (C-1…C-3). Font stack `Calibri, Carlito, "Segoe UI", Arial` with Carlito (OFL) self-hosted as Latin-subset WOFF2 (`resources/fonts/carlito/`), TTF kept for PDFs.
- **Logos (2026-11-29):** official files in `resources/images/brand/` (source; also read by the PDF header) with static copies in `public/images/brand/` for the web (no Vite manifest needed, so tests and e2e render them without a build). `<x-logo>` prints `logo-color.png` on white and `logo-white.png` with `inverse` (login on navy), `alt="Miguel Altuna LHII"`, height by class. The shared footer (`components/layouts/footer`, used by the `app` and `guest` layouts) shows Eusko Jaurlaritza + FP Euskadi (spec §11.3); no CC licence. If a logo changes, replace it in both folders.
- Sample page: `/dev/styleguide` (local only).
