<?php

/*
|--------------------------------------------------------------------------
| DUAL application settings (spec §6.3, ADR-10)
|--------------------------------------------------------------------------
|
| Fixed business rules for every cycle. Grading weights are NOT editable
| from the application. Task deadlines are pending decision P-2 and are
| configurable here.
|
*/

return [

    // Centre code that every imported row must carry (spec §7.1, COD_CENTRO).
    'centre_code' => '013020',

    // Institutional data printed on the PDFs (spec §11.3, ADR-0007). Phone: the one on the current
    // evaluation ficha (tutor column); to confirm with the centre.
    'centre' => [
        'name' => 'Miguel Altuna LHII',
        'address' => 'Agirrebide 2',
        'postal_code' => '20570',
        'city' => 'Bergara',
        'phone' => '943 899 270',
    ],

    'grading' => [
        'outcomes_weight' => 70,       // % of the learning-outcome grade inside the company grade
        'competencies_weight' => 30,   // % of the competencies average inside the company grade
        'module_weight' => 25,         // % of the company grade in the module final grade (C-11 pending)
        'decimals' => 1,               // truncated, never rounded
        // C-11 (pending, default = spec §8.4): 'truncate' (1,95 → 1,9) | 'two_decimals' (1,95).
        // The ONLY switch: GradingRules reads it, GradeCalculator::contribution() applies it.
        'contribution_mode' => env('DUAL_GRADING_CONTRIBUTION_MODE', 'truncate'),
    ],

    'invitation_ttl_days' => 7,

    'reminder_days_before' => 2,

    // Retention: purge_after = academic year ends_on + N years (RF-RET-01, A-7).
    'retention_years' => 2,

    /*
    | E15 · Retention and purge (RF-RET-*, ADR-0023). PENDING DPO (C-6, C-7, P-5): every value is the
    | spec proposal. The real purge also needs features.purge = true and, the first time,
    | `dual:purge --confirm-first-run`; without the flag only `dual:purge --dry-run` runs.
    */
    'retention' => [
        // P-5: start of the 2 years. academic_year_end (spec) | placement_end (placement ends_on).
        'anchor' => env('DUAL_RETENTION_ANCHOR', 'academic_year_end'),
        // RF-RET-03: the admin is told this many days before; the purge waits as long after the notice.
        'notice_days' => 30,
        // RF-RET-05 / P-5: instructors left without placements. delete (spec) | keep.
        'instructors' => env('DUAL_RETENTION_INSTRUCTORS', 'delete'),
        // C-7: natural-person companies without placements. pseudonymise (spec) | keep.
        'natural_person_companies' => env('DUAL_RETENTION_NATURAL_PERSON_COMPANIES', 'pseudonymise'),
        // spec §7: import runs (rows with DNI) of student imports older than this are deleted.
        'import_runs_months' => 36,
        // SEC-28: the data export of a student includes their submitted reflections (art. 15 GDPR).
        'export_includes_reflections' => (bool) env('DUAL_EXPORT_INCLUDES_REFLECTIONS', true),
    ],

    // RF-INF-03: ZIP of the student reports of a cycle/year, private disk, deleted after ttl_hours.
    'report_archives' => [
        'disk' => 'archives',
        'ttl_hours' => 72,
    ],

    // RF-RET-06 / RNF-04 (ADR-0025, docs/backups.md): checked by `dual:backup-check`.
    'backups' => [
        'retention_days' => (int) env('DUAL_BACKUP_RETENTION_DAYS', 35),
        'max_retention_days' => 35,
        'encrypted' => (bool) env('DUAL_BACKUP_ENCRYPTED', false),
        'last_restore_test' => env('DUAL_BACKUP_LAST_RESTORE_TEST'), // Y-m-d of the last restore test
        'restore_test_max_days' => 92,                               // quarterly
    ],

    // Deadline rules used by TaskRules (E8). Pending decision P-2.
    'tasks' => [
        'instructor' => ['from' => 'start', 'days' => 7],
        'documents' => ['from' => 'start', 'days' => -7],
        'plan' => ['from' => 'start', 'days' => 15],
        'follow_ups' => ['strategy' => 'evenly_spaced', 'count' => 3],
        'evaluation' => ['from' => 'end', 'days' => -15],
    ],

    // Days before ends_on from which a placement is "evaluacion_pendiente" (spec §8.3).
    'evaluation_pending_days' => 15,

    /*
    | Phase switches (ADR-10, A-3). Phase 1 shipped with all of them off; Phase 2 turns them on
    | epic by epic (E12: reflections).
    */
    'features' => [
        'planning' => (bool) env('DUAL_FEATURE_PLANNING', true),
        'reflections' => (bool) env('DUAL_FEATURE_REFLECTIONS', true),
        'evaluation' => (bool) env('DUAL_FEATURE_EVALUATION', true),
        'purge' => (bool) env('DUAL_FEATURE_PURGE', false),
        // E16 · RF-AUT-09: SSO with the centre accounts. Off until C-15 is decided (ADR-0022).
        'sso' => (bool) env('DUAL_FEATURE_SSO', false),
    ],

    'security' => [
        // C-13: Password::uncompromised() sends a 5-char SHA-1 prefix to HIBP. DPO must approve.
        'password_uncompromised' => (bool) env('DUAL_PASSWORD_UNCOMPROMISED', false),
        'password_min_length' => 12,

        // SEC-09: TOTP 2FA is mandatory for admins. Can only be switched off in the local env.
        'admin_two_factor_required' => (bool) env('DUAL_ADMIN_2FA_REQUIRED', true),

        // SEC-02 / M5: comma-separated IPs (or CIDR) of the reverse proxies whose X-Forwarded-*
        // headers are trusted. Empty = none. "*" is refused outside local (EnsureRequiredKeys).
        'trusted_proxies' => env('TRUSTED_PROXIES'),

        // Blind index key for DNI/NIE (ADR-12). Must differ from APP_KEY.
        'dni_hash_key' => env('DNI_HASH_KEY'),

        // SEC-07
        'rate_limits' => [
            'login_per_minute' => 5,
            'password_reset_per_hour' => 3,
            'password_reset_per_ip_per_hour' => 20,
            'invitations_per_hour' => 30,
        ],

        // ADR-04: see docs/adr/0004-csp-alpine.md
        'csp' => [
            'enabled' => (bool) env('DUAL_CSP_ENABLED', true),
            'report_only' => (bool) env('DUAL_CSP_REPORT_ONLY', false),
        ],
    ],

    // UX-03: warn the user this many minutes before the session expires.
    'session_warning_minutes' => 5,

    // UX-13: date and number formats per locale.
    'formats' => [
        'eu' => ['date' => 'Y/m/d', 'datetime' => 'Y/m/d H:i', 'decimal_separator' => ',', 'thousands_separator' => '.'],
        'es' => ['date' => 'd/m/Y', 'datetime' => 'd/m/Y H:i', 'decimal_separator' => ',', 'thousands_separator' => '.'],
    ],

    'locales' => ['eu', 'es'],

    // Documents (E8): private disk and upload limits (RF-DOC-03, SEC-17).
    'documents' => [
        'disk' => 'documents',
        'max_kb' => 10240,
        'mimes' => ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png'],
    ],

    // Follow-ups (E9). P-1: the detailed content of each follow-up is pending. Extra free-text
    // fields are stored in follow_ups.extra (json) without a migration: list their keys here
    // per sequence (1, 2, 3) and add the labels in lang/{eu,es}/follow_ups.php under 'extra'.
    'follow_ups' => [
        'extra_fields' => [1 => [], 2 => [], 3 => []],
        'text_max' => 5000,
    ],

    // Monthly reflection (E12, RF-REF-*). meeting_days = deadline of the tutor task created when the
    // student asks to talk ("¿quieres hablar con tu tutor?"), counted from the submission.
    // The reminder runs on day 25 (routes/console.php, RF-REF-04).
    'reflections' => [
        'text_max' => 3000,
        'meeting_days' => 7,
    ],

    // Imports (E2-E4): SEC-19.
    'imports' => [
        'disk' => 'imports',
        'max_kb' => 5120,
        'max_rows' => 5000,
        // B3: total size of an .xlsx/.xlsm once inflated (zip bomb guard), checked before reading.
        'max_uncompressed_mb' => 50,
        // E3: DNI/NIE control letter. Always enforced in production; can be relaxed elsewhere because the
        // anonymised fixtures carry invalid letters (then it is only a warning). See tests/Fixtures/README.md.
        'strict_dni' => (bool) env('DUAL_IMPORT_STRICT_DNI', true),
    ],

    // E16 · RF-TAR-07: weekly digest for the tutors (dual:weekly-digest, ADR-0021).
    // day = ISO day of the week (1 = Monday). Horizons in days, counted from the run date.
    'digest' => [
        'day' => (int) env('DUAL_DIGEST_DAY', 1),
        'time' => env('DUAL_DIGEST_TIME', '07:30'),
        'timezone' => env('DUAL_DIGEST_TIMEZONE', 'Europe/Madrid'),
        'follow_up_days' => 14,
        'evaluation_days' => 14,
    ],

    // E16 · bulk Excel exports for the admin (ADR-0021). Files live on the private "exports"
    // disk and are deleted after ttl_hours (dual:purge-exports). Lists with more rows than
    // sync_max_rows are generated in the queue.
    'exports' => [
        'disk' => 'exports',
        'ttl_hours' => 72,
        'sync_max_rows' => 500,
    ],

    // E16 · RF-AUT-09 / C-15: SSO (ADR-0022). Only links existing accounts by e-mail; never
    // creates users. provider = google (Workspace) | microsoft (Entra ID, single tenant).
    'sso' => [
        'provider' => env('DUAL_SSO_PROVIDER', 'google'),
        'allowed_domain' => env('DUAL_SSO_ALLOWED_DOMAIN'),
        'google' => [
            'client_id' => env('DUAL_SSO_GOOGLE_CLIENT_ID'),
            'client_secret' => env('DUAL_SSO_GOOGLE_CLIENT_SECRET'),
            'redirect' => '/auth/sso/callback',
        ],
        'microsoft' => [
            'client_id' => env('DUAL_SSO_MICROSOFT_CLIENT_ID'),
            'client_secret' => env('DUAL_SSO_MICROSOFT_CLIENT_SECRET'),
            'tenant' => env('DUAL_SSO_MICROSOFT_TENANT'),
            'redirect' => '/auth/sso/callback',
        ],
    ],
];
