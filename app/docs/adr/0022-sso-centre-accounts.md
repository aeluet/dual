# ADR-0022 · SSO with the centre accounts (RF-AUT-09) — pending C-15

- **Status:** accepted as an implementation, **off** (`DUAL_FEATURE_SSO=false`) until the centre decides **C-15**
- **Context:** RF-AUT-09 ("Fase futura"). The institutional domain is not confirmed: `@imaltuna.com` (evaluation ficha) vs `@maltuna.eus` (templates), and neither is the IdP (Google Workspace or Microsoft 365). The decision belongs to the centre's ICT lead (C-15, P-9).

## Decision

- **Laravel Socialite** (`laravel/socialite`), provider chosen by `DUAL_SSO_PROVIDER`: `google` (Workspace, default) or `microsoft` (Entra ID). The Microsoft provider is our own small `MicrosoftEntraProvider` (tenant endpoints + Graph `/me`), so we need no extra package. It must be a **single tenant** (`DUAL_SSO_MICROSOFT_TENANT`); `common`, `organizations` and `consumers` are refused.
- Enabled only when `dual.features.sso` is on **and** `DUAL_SSO_ALLOWED_DOMAIN` is set **and** the client id/secret (and tenant) exist (`SsoProviderFactory::enabled()`). Otherwise the routes answer 404 and the login page shows no button.
- Routes `sso.redirect` / `sso.callback` (`/auth/sso/*`, guest, throttle 10/min) live in `routes/shared/sso.php` and remove the group's `auth/active/two-factor.admin` middleware with `withoutMiddleware`, so `web.php` stays untouched.
- **State and PKCE:** Socialite keeps `state` in the session and compares it with `hash_equals` (InvalidStateException → refused). PKCE S256 is always on (`enablePKCE()`): the verifier lives in the session and is sent with the token request. The session id is regenerated after a successful callback.
- **Linking, never creating** (`LinkSsoAccount`):
  1. the e-mail must be in the allowed domain (an exact match after the only `@`), and for Google the `hd` claim must be that domain and `email_verified` true;
  2. a user with that e-mail must exist and be active (invited, not yet activated accounts are refused);
  3. on the first SSO login the IdP subject is stored (`users.sso_provider`, `sso_subject`, `sso_linked_at`, unique pair); later logins must carry the same subject, so an address reassigned at the IdP cannot take over the account.
  Every refusal shows the same generic message; the reason (`domain_not_allowed`, `hosted_domain_mismatch`, `email_not_verified`, `unknown_user`, `inactive_user`, `subject_mismatch`, `invalid_state`…) goes to the `security` log only (`sso_failed`), with ids and no e-mail.
- **2FA:** the IdP does **not** replace the app's TOTP (default proposal of the brief). A user with confirmed 2FA goes to Fortify's challenge (`login.id` in the session, not logged in yet); an admin without 2FA is sent to set it up by `EnsureTwoFactorForAdmins`, exactly as with a password. If the centre enforces MFA at the IdP and wants to rely on it, this can be revisited in a new ADR (e.g. trusting the `amr` claim), never by turning SEC-09 off.
- Password login stays available; SSO is an additional way in.

## Pending (C-15 / P-9)

- The domain (`DUAL_SSO_ALLOWED_DOMAIN`) and the provider, plus registering the OAuth client (redirect URI `https://<host>/auth/sso/callback`) with the centre's IdP.
- Whether the students (CFGM minors, SEC-29) may use SSO: today any existing active account of the allowed domain may. Students usually sign up with a personal e-mail, which the domain check refuses.
- The DPO should know that the IdP learns when a user logs into the app.
