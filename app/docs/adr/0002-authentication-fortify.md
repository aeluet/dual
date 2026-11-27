# ADR-0002 · Authentication with Laravel Fortify and own views

- **Status:** accepted (plan ADR-02)
- **Decision:** Fortify (headless) for login, logout, password reset, password confirmation and TOTP 2FA. Our own Blade views in `resources/views/auth/*` (registered in `FortifyServiceProvider`). Public registration and passkeys are disabled.
- **Consequences:** login only for `users.active = true` with a password (`Fortify::authenticateUsing`). 2FA is mandatory for admins via `EnsureTwoFactorForAdmins` (alias `two-factor.admin`); it can be switched off only in `local` with `DUAL_ADMIN_2FA_REQUIRED=false`. Password reset is limited to 3/h by `ThrottlePasswordResetLinks` because Fortify does not throttle that route.
