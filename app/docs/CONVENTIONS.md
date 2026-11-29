# Conventions for the DUAL app (read before starting an epic)

Several agents/developers work **in parallel worktrees** on E2–E10 and merge into `main`.
These rules exist so that merges do not conflict. Source of truth: `../spec.md` > `../plan.md` > this file.

## 1. Running the app and the tests

```bash
cd app
composer install && npm ci
cp .env.example .env && php artisan key:generate   # then set DNI_HASH_KEY (php -r "echo 'base64:'.base64_encode(random_bytes(32));")
# local DB: Docker container dual-mysql on 127.0.0.1:3307 (db dual / user dual / pass dual)
php artisan migrate:fresh --seed        # roles, current academic year, WAG + DevSeeder (local)
npm run build                           # or npm run dev
php artisan serve                       # http://127.0.0.1:8000  (queue: php artisan queue:work)

composer test        # Pest on SQLite :memory: — safe to run in parallel worktrees
composer test:mysql  # same suite on MySQL (DB dual_test on the container) — run before merging
composer lint        # Pint --test + Larastan level 6 (must be clean, no baseline)
composer lang:check  # eu ↔ es key parity
composer format      # Pint (fix)
```

Test credentials (local, `DevSeeder`): see `README.md`.

## 2. Where things go

| What | Where | Notes |
|---|---|---|
| Models | `app/Domain/<Context>/Models` | explicit `$fillable` (arch test), casts in `casts()`, PHPDoc `@property` for Larastan |
| Business logic | `app/Domain/<Context>/Actions/*` | `final` invokable class, constructor injection, no HTTP/Livewire imports (arch test) |
| Enums | `app/Domain/<Context>/Enums` | string-backed, `use HasTranslatedLabel; const LANG = '<file>.<group>';` ; status-like enums implement `App\Support\Ui\Chippable` |
| Domain events | `app/Domain/<Context>/Events` | after-commit (`ShouldDispatchAfterCommit`) when fired inside transactions |
| Listeners | `app/Domain/<Context>/Listeners` | **auto-discovered** by Laravel (type-hinted `handle(Event $e)`): do not edit a provider to register them |
| Jobs | `app/Domain/<Context>/Jobs` | `ShouldBeEncrypted` when they carry personal data (SEC-20) |
| Console commands | `app/Console/Commands` (auto-discovered); schedule in `routes/console.php` — **append your line at the end** | prefix `dual:` |
| Livewire screens | `app/Livewire/{Admin,Tutor,Student,Shared}/<Feature>/*` + views in `resources/views/livewire/...` | full-page: `#[Layout('components.layouts.app')]` |
| Policies | `app/Policies/<Model>Policy.php` | registered with `Gate::policy` in `AppServiceProvider::registerPolicies()` (E1 already registered Placement, Student, Document, Module, LearningOutcome, FollowUp, ImportRun, User). New policy = one new line there. |
| Migrations | `database/migrations` | M1–M5 exist. New ones: timestamp prefix `2026_12_<epic>…`, never edit an existing migration after merge |
| Factories | `database/factories/<Model>Factory.php` | resolved automatically for `App\Domain\*` models |
| Tests | `tests/{Unit,Feature,Authorization,Arch}/<Context>/` | one file per feature; fixtures in `tests/Fixtures/` |

## 3. Routes — one file per epic

`routes/web.php` mounts the areas inside `auth + active + two-factor.admin`:

| File | URL prefix | Name prefix | Middleware |
|---|---|---|---|
| `routes/admin.php` → `routes/admin/*.php` | `/admin` | `admin.` | `role:admin` |
| `routes/tutor.php` → `routes/tutor/*.php` | `/tutor` | `tutor.` | `role:tutor` |
| `routes/student.php` → `routes/student/*.php` | `/student` | `student.` | `role:student` |
| `routes/shared.php` → `routes/shared/*.php` | none | none | Policies only (multi-role screens, e.g. the placement file, document download) |

**Never edit `web.php` or the area files**: create `routes/<area>/<epic>.php` (e.g. `routes/admin/imports.php`, `routes/shared/placements.php`). Use full route names like `admin.imports.placements.create`. Public routes (only login/password/invitations) are already there.

## 4. Navigation menu — one file per epic

Add `config/navigation/<epic>.php` returning a list of entries (`key`, `route`, `label` lang key, `icon`, `roles`, `order`, `active` pattern, optional `feature` / `can` / `hide_for_roles` — hides the entry when the user also has one of those roles, e.g. the tutor catalog for an admin+tutor). See `config/navigation/core.php` for the contract and order ranges. The layout (`components/layouts/app.blade.php`) is never touched. Icons available: see `resources/views/components/icon.blade.php` (add new `@case`s at the end if needed).

## 5. Translations — one file per domain

- All UI text through `__('file.key')`; default locale `eu`, also `es`. Every key in **both** `lang/eu/` and `lang/es/` (CI: `composer lang:check`).
- Files owned by each epic (create them; do not put your keys in someone else's file):
  - shared vocab already created by E1: `ui`, `nav`, `auth`, `identity`, `legal`, `home`, `placements` (statuses, modalities, missing, tabs), `catalog` (levels, alias sources), `imports` (kinds, row actions/statuses), `documents` (types), `tasks` (types, statuses, state), `follow_ups` (types, statuses), `validation`.
  - E2 → `catalog.php` (add top-level groups, e.g. `'cycles' => [...]`, `'outcomes' => [...]`); E3 → `import_placements.php`; E4 → `import_calendar.php`; E5 → `placement_file.php` + `students.php`; E6 → `tutors.php`; E7 → `invitations.php`; E8 → `documents.php`/`tasks.php` (append new top-level groups at the end); E9 → `follow_ups.php` (append); E10 → `dashboard.php`; E12 → `reflections.php`.
  - Menu labels: add them to your own file (`'nav' => [...]` group), not to `nav.php`.
- Catalogue texts (modules, IE) are Basque only: render them with `lang="eu"` (`Column::lang('eu')` in tables).
- Dates/decimals: `format_date()`, `format_datetime()`, `format_decimal()`, `Format::tenths()` (grades in integer tenths).

## 6. Authorisation (RF-ROL-01/02, SEC-10)

- **Placements are only queried through `Placement::visibleTo($user)`** outside `app/Domain` (arch test forbids `Placement::query()/where()/find()…` in `app/Livewire` and `app/Http`).
- Every Livewire method that reads or writes calls `$this->authorize(...)`; public props holding ids use `#[Locked]`.
- **Public Livewire methods are browser-callable actions**: they return `void` and authorise. Helpers that return data (lookups, URLs, names, search results) are `protected`/`private` and are computed in `render()` (views may call `$this->helper()`). `tests/Arch/LivewirePublicMethodsTest.php` enforces it; a justified exception (a download/redirect action) goes into its allow-list (ADR-0017).
- Companies and instructors are shared: use `changeCompany` (Placement, admin only), `Company::update` and `Instructor::update` (CompanyPolicy / InstructorPolicy), not `Placement::update`, before touching them (ADR-0017).
- Pages addressed by placement/document id resolve through `Placement::visibleTo($user)->findOrFail()` → 404 when not visible; keep 403 for actions on what the user can see.
- Current tutor = `placements.tutor_id` (ADR-08). Helpers: `$placement->isTutoredBy($user)`, `$placement->belongsToStudentUser($user)`, `$user->isAdmin()/isTutor()/isStudent()`.
- Abilities already defined (use them, extend the policy if needed): Placement `viewAny, view, create, update, updateModality, assignTutor, manageInstructor, updateStudentEmail, sendInvitation, viewTutoring, manageTutoring, viewPlan, generateReport, viewHistory, delete(false)`; Document `viewAny(placement), view, download, create(placement), delete`; Module/LearningOutcome `viewAny, view, create, update, import(cycle)`; FollowUp `viewAny(placement), view, create(placement), update, close, reopen`; ImportRun `viewAny, view, create(kind), apply, discard`; User `viewAny, create, update, invite`; Gate `viewAdminDashboard`.
- Tests: `$this->actingAs($user)` marks the session as having passed the 2FA challenge when the user has 2FA (`Tests\TestCase`); use `$this->be($user)` to test a session without it.
- **Authorisation tests = datasets** `[role, ability, own?, allowed]`, see `tests/Authorization/PlacementPolicyTest.php` (helpers `actor($role)` and `placementFor($user, $role, $own)` are defined there; copy the pattern into your own file, e.g. `tests/Authorization/DocumentDownloadTest.php`, and also hit the HTTP route/Livewire component: 200 vs 403). One row per cell of spec §3 you touch.

## 7. Extension points (contracts other epics rely on)

| Point | Class / name | Used by |
|---|---|---|
| Generic invitation | `App\Domain\Identity\Actions\InviteUser($invitee, $sender, ?Placement, 'staff'|'student'): IssuedInvitation`; throws `TooManyInvitations` (30/h/sender) | E7 student access (create the inactive `User` with role `student` first, link `students.user_id`) |
| Accept / revoke | `AcceptInvitation`, `RevokeInvitations($user)` (call on resend/email change, RF-AUT-06); event `Identity\Events\InvitationAccepted` | E7 (listener updates `placements.invitation_status` → `InvitationStatus::Active`) |
| Staff | `CreateStaffUser`, `SyncRoles` (only place where roles change, logged) | — |
| Completeness | `Placements\Actions\IsComplete` (`__invoke`, `missing()` → keys in `placements.missing.*`); `SyncCompleteness` runs automatically from the observers | E5, E7 ("Falta tutor") |
| Event | `Placements\Events\PlacementBecameComplete` (after commit, may fire again after incomplete→complete: be idempotent) | E8 `TaskGenerator` listener |
| Status | `Placements\Actions\ComputeStatus` (`__invoke(StatusFacts, today)`, `forPlacement()`); applied on every save by `PlacementObserver` | E5 `dual:refresh-statuses`; E11 sets `planActive` (active `IndividualPlan`), E13 extends `StatusFacts` |
| Retention | `Placements\Actions\ComputePurgeAfter` (applied on save; `forPlacement()`, P-5 anchor `dual.retention.anchor`); E15: `Retention\Actions\{PurgeCandidates, PurgeExpiredData, PseudonymiseCompany, NotifyUpcomingPurge}`, `dual:purge` (real run only with `features.purge` + `--confirm-first-run` the first time), `dual:purge-notice`. **A new table that hangs from a placement must be deleted in `PurgeExpiredData` (and its test)**; companies are never deleted (`CompanyDeletionForbidden`) (ADR-0023) | E15, all |
| Archives / export (E15) | `Retention\Actions\RequestReportArchive` + job `BuildReportArchive` (ZIP on the private disk `archives`, never `report_reflections`); `Retention\Actions\BuildStudentDataExport` (SEC-28; new personal fields must be added there); `StudentPolicy::export`; screen `admin.retention.index`; `dual:backup-check` (ADR-0024/0025, `docs/backups.md`) | E15, E16 |
| Normalisers | `Domain\Shared\Normalizers\{Dni, Cif, PersonName, CompanyName, CycleName, Text}`; rules `Domain\Shared\Rules\{ValidDni, ValidCif}` | E2–E5 |
| DNI look-up | `Student::findByDni()`, `Student::query()->whereDni()`; `DniHasher` | E3, E5 |
| Cycle alias | `CycleAlias::resolve($rawName)` (normalises), `CycleName::codeFromIeFileName()` | E2, E3, E4 |
| Calendar match keys | `students.match_name` (= `PersonName::matchKey(l1, l2, first)`), `companies.name_normalized` | E4 |
| Security log | `App\Support\Logging\SecurityLog::event('snake_case_event', [...ids only])` (masks DNI/emails) | all |
| Exports | `App\Support\Spreadsheet\SafeCell::text()/row()` on every exported cell (CSV/Excel formula injection); Excel exports also bind values as text (`config/excel.php`) | all exports |
| OOXML checks | `App\Support\Files\ZipContainer::expandsOver()/entries()` (zip bomb, macros, external links) before parsing an uploaded Office file | imports, documents |
| Masking for UX-04 | `MaskPersonalData::email()` → `a•••@example.com` | E7 |
| Files | disks `documents`, `imports` (private) ; limits in `config('dual.documents')`, `config('dual.imports')` | E2–E4, E8 |
| PDF (ADR-0007) | `App\Support\Pdf\PdfRenderer::render/download/inline(new PdfDocument(view, data, title, lang, orientation))`; views extend `pdf.layouts.base`; `<x-pdf.bilingual key>` | E13 ficha, E14 report, plan matrix |
| Grades (E13) | `Domain\Shared\ValueObjects\Grade` (tenths), `Domain\Evaluation\Support\GradeCalculator` (§8.4, C-11 via `dual.grading.contribution_mode`) | E13, E14 |
| Reflections (E12) | `Reflections\Support\ReflectionMonths` (months, `isEditable`, `state`, `label`), `SaveReflection`, `CommentReflection`; `<livewire:reflections.latest :placement-id>` (RF-SEG-03), `<livewire:reflections.current-month :placement>` (RF-DSH-02); `TaskType::ReflectionMeeting` (ADR-0018) | E11 follow-up form, E14 report |
| Plan (E11) | `Planning\MatrixBuilder::forPlan($plan): PlanMatrix` (plain data: months × module/IE/activity, degree + `PlanMatrix::degreeVariant()`), `CoverageCalculator::forPlan()`, `PlanDegrees` (closed follow-ups only), `SaveFollowUpDegrees` (only the active plan's IE, RF-PLA-03); partial `planning.partials.matrix`; `<livewire:planning.plan-tab :placement>`; route `tutor.plan.edit`; `dual:enable-planning` (A-3) (ADR-0019) | E13 (plan modules/IE), E14 report + matrix PDF |
| Evaluation (E13) | `Evaluation\Actions\{StartEvaluation, SaveEvaluation, CompleteEvaluation, ReopenEvaluation, CloseEvaluation}`; `Placement::evaluation()`; `EvaluationFicha::fromEvaluation()`; route `tutor.evaluation.pdf`; `<livewire:evaluation.form :placement>` (ADR-0020) | E14, E15 |
| Report (E14) | `Reports\Jobs\GenerateStudentReport` (queued, encrypted), `Reports\Actions\BuildStudentReport`; `StoreDocument::storeGenerated()`; document types `report` / `report_reflections` + `Documents\Support\DocumentVisibility` (who sees which type); `<livewire:reports.generate :placement>`; route `plan.matrix.pdf` (RF-PLA-08) (ADR-0020) | E15 (RF-INF-03 ZIP) |
| Digest (E16) | `Digest\Actions\SendWeeklyDigests` / `BuildDigestCounts` (counts only), `dual:weekly-digest` (`config('dual.digest')`), opt-out `users.weekly_digest` + `tutor.digest.preferences` (ADR-0021) | — |
| Exports (E16) | `Exports\Actions\RequestExport($user, ExportKind, $filters)` → queued `GenerateExport` (private `exports` disk, `expires_at`), `AuditExport` (activity + security log), `admin.exports.index/download`, `dual:purge-exports` (ADR-0021) | new bulk exports |
| SSO (E16) | `Identity\Sso\SsoProviderFactory::enabled()` (flag `dual.features.sso` + `DUAL_SSO_ALLOWED_DOMAIN`), `LinkSsoAccount` (never creates users), routes `sso.redirect/callback` (ADR-0022, C-15 pending) | — |
| Config | `config('dual.*')`: grading, tasks, invitation_ttl_days, reminder_days_before, retention_years, features, security, formats | all |

## 8. UI components

- `App\Livewire\Shared\DataTable` (abstract): implement `authorizeAccess()`, `query()` (scoped + eager loaded), `columns()` (list of `Column::make(key, label)->sortable(?dbColumn)->value(fn)->view('partials.table.status-chip', fn)->rowHeader()->lang('eu')`), `caption()`, optional `emptyMessage()`, `defaultSort()`. Sorting is whitelisted; pagination is server-side; mobile renders cards. Example: `app/Livewire/Admin/Users/StaffTable.php`.
- `<x-confirm-dialog id title confirm-label confirm-action danger>` + opener `data-dialog-open="id"`; from PHP `$this->dispatch('dialog-open', id: '…')`. The body must say what happens and to whom (UX-04).
- `<x-tabs id :tabs active label>` + `<x-tabs.panel tabs name :active>`.
- `<x-status-chip :status="$chippable"/>` or `variant/icon/label` (variants: bad, warn, good, navy, muted). Never colour alone.
- `<x-form.input name label type hint required …wire:model>`, `<x-form.error-summary/>`, `<x-icon name>`.
- Status messages: `$this->dispatch('announce', message: __('…'), level: 'success'|'error'|'info')` (aria-live). Flash for redirects: `->with('status', 'lang.key')`.
- **CSP (ADR-0004): no arrow functions / template literals / globals in Alpine expressions, no `<script>` in views, no inline `style=""`, no `{!! !!}` (arch test).** Logic goes to `resources/js/components/*.js` (`Alpine.data`).

## 9. Git

- Small conventional commits (`feat(e3): …`, `fix:`, `test:`, `docs:`). Never commit `.env`. Never `git push` from agents.
- Before merging: `composer lint && composer lang:check && composer test:mysql && npm run build`.
- Conflicts are expected only in `composer.lock`/`package-lock.json` (avoid adding packages; if needed, coordinate) and in `AppServiceProvider::registerPolicies()` (one line each).
