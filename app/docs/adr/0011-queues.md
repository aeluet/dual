# ADR-0011 · Database queue driver

- **Status:** accepted (plan ADR-11)
- **Decision:** `QUEUE_CONNECTION=database`, `queue:work --tries=3 --max-time=3600` under Supervisor. Invitation mails are queued (`InvitationNotification implements ShouldQueue`), so locally run `php artisan queue:work` (or `composer dev`) to see them in the log mailer. Jobs with personal data implement `ShouldBeEncrypted` (SEC-20).
