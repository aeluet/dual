# ADR-0001 · Framework: Laravel 12, PHP ≥ 8.3, MySQL 8

- **Status:** accepted (plan §2 ADR-01, spec §6.1)
- **Decision:** Laravel 12 on PHP 8.3+ (dev: 8.5, CI: 8.4), MySQL 8 (`utf8mb4_unicode_ci`).
- **Notes:** tests run on SQLite in memory by default (`composer test`, parallel-friendly) and on MySQL in CI / `composer test:mysql`. Migrations must stay portable (no MySQL-only column types).
