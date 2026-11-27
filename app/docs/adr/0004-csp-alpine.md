# ADR-0004 · CSP and Alpine with Livewire 3 (spike S0-3) — CLOSED

- **Status:** accepted · 2026-11-27 · closes C-16 for Livewire/Alpine
- **Context:** SEC-16 requires `default-src 'self'` without `'unsafe-eval'`. Livewire 3 (3.8.12) bundles the *standard* Alpine 3.15 build inside `livewire.esm.js`. Its evaluator compiles every expression (`wire:click`, `wire:model`, `x-on`, `x-show`…) with `new AsyncFunction(...)`, which a CSP without `'unsafe-eval'` blocks. The `@alpinejs/csp` package cannot simply replace it because Alpine is inlined in the Livewire bundle (not an `import` that a bundler alias could swap), and Livewire 3 has no `csp_safe` option (that arrives with Livewire 4).

## What we tried

1. Stock Livewire 3 + strict CSP → every Alpine/Livewire expression would need `'unsafe-eval'` (the code path is `generateFunctionFromString`, verified in `vendor/livewire/livewire/dist/livewire.esm.js`).
2. **Chosen:** bundle Livewire manually (`config/livewire.php: inject_assets=false`, `@livewireScriptConfig` in the layouts, `import { Livewire, Alpine } from 'vendor/livewire/livewire/dist/livewire.esm'` in `resources/js/app.js`) and, **before `Livewire.start()`**, call Alpine's public `setEvaluator()` / `setRawEvaluator()` with a port of the official CSP evaluator (`resources/js/alpine-csp.js`). It reuses the AST interpreter of `@alpinejs/csp/src/parser.js` (3.17.5: tokenizer + parser, no `eval`, blocks access to globals) and the bundled Alpine's own `injectMagics`, `closestDataStack` and `mergeProxies`, so `$wire`, `$dispatch`, `$refs` keep working.

## Result (real browser, Chrome via DevTools, page `/dev/csp-spike`, CSP header below)

| Check | Result |
|---|---|
| Console CSP violations on load and during the whole run | **0** |
| Form: `wire:submit`, `wire:model`, server validation errors, `wire:model.live` round-trip | ✅ |
| Alpine `x-data="counter"` (Alpine.data component), `x-on:click`, `x-text`, `x-show` + `x-cloak`, `x-bind:aria-expanded` | ✅ |
| Inline object `x-data="{ inline: 1 }"` with `inline = inline + 1` | ✅ |
| `$wire.set('live', 'from-alpine')` from Alpine | ✅ |
| Modal (`<x-confirm-dialog>`, native `<dialog>`): opens, focus inside, `wire:click` confirm, closes, focus returns to the opener | ✅ |
| DataTable: `wire:click="sort('name')"` toggles `aria-sort`, pagination `nextPage('page')`, `#[Url]` query string | ✅ |
| `wire:confirm`, `$this->dispatch('announce')` → aria-live region, dispatch → open dialog | ✅ (staff screen) |

Final header (`App\Http\Middleware\SecurityHeaders`, per-request nonce from `Vite::useCspNonce()`; Livewire picks it up automatically):

```
default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self' 'nonce-…'; img-src 'self' data:;
font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'
```

plus `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera, microphone, geolocation, payment, usb, browsing-topics off), `Cross-Origin-Opener-Policy: same-origin`, `X-XSS-Protection: 0` (C-13), HSTS on HTTPS/production. With `npm run dev` in `local` the Vite origin is added to script/style/font/connect-src. No `'unsafe-eval'`, no `'unsafe-inline'`: **no risk acceptance is needed.**

## Rules that follow (binding for every epic)

- Alpine expressions: only property access, method calls, assignments, literals, operators, ternaries. **No arrow functions, no `await`, no template literals, no globals (`window`, `document`, `console`), no `x-html`.** Put logic in an `Alpine.data()` component in `resources/js/components/` and register it in `components/index.js`.
- No `<script>` blocks in views and no Livewire `@script`/`$js` inline blocks (they need eval). No inline `style="…"` attributes in markup (style-src has no `'unsafe-inline'`; Alpine's `x-show` uses CSSOM and is fine).
- Prefer the vanilla delegated helpers already present (`data-dialog-open`, `data-dialog-close`, `data-menu-toggle`, tabs) over Alpine when possible.
- Upgrading Livewire: re-run `/dev/csp-spike` (local) and check the console. When moving to Livewire 4, replace `alpine-csp.js` with its native `csp_safe` option.
- Filament stays out (ADR-0003).

## Risks

- The port relies on Alpine's public API (`setEvaluator`, `setRawEvaluator`, `injectMagics`, `closestDataStack`, `mergeProxies`) and on `@alpinejs/csp/src/parser.js` (not a documented entry point). Both are pinned in `package-lock.json`/`composer.lock`; the spike page is the regression check (to be automated with Playwright, ADR-0014).
- A few Alpine plugins bundled in Livewire evaluate expressions (`x-mask`, `x-intersect`…): they go through the same evaluator, so the same syntax limits apply.
