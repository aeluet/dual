# ADR-0017 · Security hardening after the review of `main` (A1–A2, M1–M5, B1–B10)

- **Status:** accepted · 2026-11-28
- **Context:** a security review of `main` (after E1–E8) found the issues below. Each fix has a test that failed before the change.

## Decisions

### Shared companies and instructors (M3), refines spec §3
Spec §3 lets the tutor "ver/editar datos del alumno **y empresa**" and "editar datos del instructor". Companies and instructors are **shared** by many placements, so editing them changed other tutors' files, and changing `company_id` gave access to the instructors (name, e-mail, phone) of any company. Rule, now in the Policies:

| Action | Admin | Tutor | Student |
|---|:-:|:-:|:-:|
| Move a placement to another company (`PlacementPolicy::changeCompany`, company search) | ✅ | — | — |
| Edit company name/territory (`CompanyPolicy::update`) | ✅ | only if **every** placement of the company is tutored by them (a placement without tutor counts as someone else's) | — |
| Correct instructor data (`InstructorPolicy::update`) | ✅ | only if the instructor is current in one of their placements and in **no** placement of another tutor | — |
| Change the instructor of their placement (`manageInstructor`) | ✅ | ✅ (creates a new one or picks one of the same company) | — |

Otherwise the tutor sees the data read-only with a translated notice ("ask the administrator"). `InstructorPanel` only lists instructors of the placement's current company, which is safe now that only the admin can change it.

### Livewire public methods (A1)
Every public method of a Livewire component can be called from the browser. Public methods are actions (`void`) that call `authorize()`; helpers that return data are `protected`/`private` (Blade views can still call `$this->helper()`). `tests/Arch/LivewirePublicMethodsTest.php` fails on any public method returning something that is not in its allow-list (today: `render`, `Placements\Index::export`, `Admin\Imports\Preview::downloadErrors`, `Placements\Create::save`). `TutorPanel::selectedTutorName()` is computed in `render()` and only for active tutors.

### Sessions and 2FA (A2, B1)
- **No "remember me"** (SEC-03): removed from the login view; `IgnoreRememberMe` drops a forged `remember` field; a migration clears the stored `remember_token`s so old recaller cookies stop working.
- **2FA per session:** `App\Listeners\MarkTwoFactorPassed` stores `auth.two_factor_passed = user id` on `ValidTwoFactorAuthenticationCodeProvided` (login challenge) and `TwoFactorAuthenticationConfirmed` (set-up). `EnsureTwoFactorForAdmins` logs out any session of a user with confirmed 2FA that lacks the mark and sends it to `/two-factor-challenge` (also on the `/two-factor` set-up page). Applies to every user with confirmed 2FA (admins always; tutors who opted in). Livewire update requests re-run it (`Livewire::addPersistentMiddleware`). Tests: `actingAs()` (in `Tests\TestCase`) marks the session for users with 2FA; `be()` does not.
- **Password change:** `UpdateUserPassword`/`ResetUserPassword` rotate `remember_token` and delete the user's other rows in `sessions` (`App\Support\Auth\EndOtherSessions`); `AuthenticateSession` in the web group logs out other sessions on their next request.

### Account enumeration (M1, B8)
- `UniformPasswordResetLinkResponse` is bound as Fortify's `FailedPasswordResetLinkRequestResponse`: unknown e-mail, `RESET_THROTTLED` and success give the same message (`passwords.sent`, "if the address exists…") and the same HTTP status.
- Extra limit of 20 reset requests/hour per IP whatever the e-mail (`dual.security.rate_limits.password_reset_per_ip_per_hour`), on top of 3/h per e-mail+IP.
- Login always runs one `Hash::check` (against a dummy hash for unknown or inactive users). Not mitigated: the reset mail is only sent for existing users, so there is still a small timing difference on `/forgot-password`.

### Exports (M2)
`App\Support\Spreadsheet\SafeCell` (moved from `ExportImportErrors::safe()`) prefixes `'` to text starting with `= + - @ TAB CR` in every export, and `config/excel.php` makes `FormulaSafeValueBinder` (a `StringValueBinder` with formula conversion) the default binder, so nothing is written as a formula.

### Queue (M4)
Every queued notification/job of `app/Domain` implements `ShouldBeEncrypted` (arch-style test). The invitation keeps the URL in the (encrypted) payload: only the token hash is stored, so the URL cannot be rebuilt from the invitation id in `toMail()`.

### Deployment (M5, B10)
- `TRUSTED_PROXIES` (comma-separated IPs/CIDR) → `config('dual.security.trusted_proxies')` → `App\Http\Middleware\TrustConfiguredProxies` (replaces `TrustProxies` in `bootstrap/app.php`, reads the config per request because config is not loaded when the middleware stack is built). `*`/`**` are never honoured.
- `EnsureRequiredKeys` refuses to boot with `APP_DEBUG=true` or `TRUSTED_PROXIES` containing `*` in every environment except `local` and `testing` (stricter than "production only", so staging is covered too).

### Smaller fixes
- **B2:** `DataTable::$perPage` only takes 10/25/50/100 (`PER_PAGE_OPTIONS`).
- **B3:** imports: total uncompressed size of an OOXML file ≤ `dual.imports.max_uncompressed_mb` (50), checked with `ZipArchive` at upload and in `SpreadsheetReader` before PhpSpreadsheet (`App\Support\Files\ZipContainer`).
- **B4:** `MaskPersonalDataTap` on the default channels (`stack`, `single`, `daily`, `stderr`, `syslog`, `errorlog`).
- **B6:** `Documents\Panel::_startUpload` and `updatingUpload` authorise `Document::create`; the form is not rendered for students.
- **B7:** `/placements/{id}` and `/documents/{id}/download` resolve through `Placement::visibleTo()` → **404** for what the user cannot see. 403 remains for actions on resources the user does see.
- **B9:** uploaded DOCX/XLSX documents containing `vbaProject.bin` or `externalLinks/` are refused.

## Pending
- **B5** (activity-log retention) belongs to E15 (retention/purge): not done here.
- The timing difference of `/forgot-password` (mail sent only for existing users) could be removed by queueing the reset mail.
