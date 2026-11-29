# DUAL · Miguel Altuna LHII

DUAL placement tracking application (Laravel 12, Livewire 3, MySQL 8). Requirements: `../spec.md`; engineering plan: `../plan.md`; decisions: `docs/adr/`; **conventions for contributors: `docs/CONVENTIONS.md`**.

## Quick start (local)

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php -r "echo 'DNI_HASH_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;" >> .env
# DB: docker container dual-mysql → 127.0.0.1:3307, db dual, user dual / dual (DB_PASSWORD=dual)
# For local only: DUAL_ADMIN_2FA_REQUIRED=false (admin without TOTP), DUAL_PASSWORD_UNCOMPROMISED=false
php artisan migrate:fresh --seed
npm run build && php artisan serve      # or: composer dev (server + queue + logs + vite)
```

## Local test accounts (DevSeeder, local environment only)

| Role | Email | Password |
|---|---|---|
| Admin (2FA skipped only if `DUAL_ADMIN_2FA_REQUIRED=false`) | `admin@dual.test` | `dual-garapena-2026` |
| Tutor (WAG, tutors the sample student) | `tutor1@dual.test` | `dual-garapena-2026` |
| Tutor | `tutor2@dual.test` | `dual-garapena-2026` |
| Student (DNI 12345678Z, WAG) | `ikaslea@dual.test` | `dual-garapena-2026` |

Developer pages (local only): `/dev/styleguide`, `/dev/csp-spike` (logged in), `/dev/pdf/evaluation-sample` (S0-4 PDF spike, ADR-0007).

## Commands

| Command | What |
|---|---|
| `composer test` | Pest on SQLite in memory |
| `composer test:mysql` | Pest on MySQL `dual_test` (container) |
| `composer lint` | Pint `--test` + Larastan level 6 |
| `composer lang:check` | eu ↔ es translation key parity |
| `npm run build` | Vite build (Tailwind 4 + Livewire/Alpine CSP bundle) |
| `php artisan dual:enable-planning [--dry-run]` | A-3: plan task + status for running placements after switching `DUAL_FEATURE_PLANNING` on (idempotent, ADR-0019) |
| `npm run e2e` | Playwright + axe on every role's screens, throw-away SQLite DB (ADR-0014). First time: `npx playwright install chromium`, or `E2E_CHANNEL=chrome npm run e2e` to use the installed Chrome |

## Production notes

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` and a **different** `DNI_HASH_KEY` are mandatory (checked at boot). `APP_DEBUG=true` is refused in every environment except `local` and `testing`.
- `SESSION_SECURE_COOKIE=true`, HTTPS forced.
- Trusted proxies (SEC-02): `TRUSTED_PROXIES=10.0.0.10,10.0.0.11` (comma-separated IPs or CIDR of the load balancer / reverse proxy). Empty = no proxy is trusted and `X-Forwarded-*` is ignored. `*` is never honoured and blocks the boot outside local (`EnsureRequiredKeys`). Without it, the login/reset rate limits and the logs see the proxy IP instead of the client's.
- No "remember me": sessions end after 120 min of inactivity and admins pass the TOTP challenge in every session (ADR-0017).
- PHP `expose_php=Off` (the built-in dev server adds `X-Powered-By`).
- Queue worker + `schedule:run` cron (ADR-0011).
